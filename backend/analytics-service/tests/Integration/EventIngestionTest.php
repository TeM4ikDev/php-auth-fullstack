<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\SalesWindowDto;
use App\Dto\Report\SearchReportQueryDto;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Enums\ReportInterval;
use App\Repositories\Interfaces\SchemaRepositoryInterface;
use App\Services\Messaging\ConsumedMessageHandler;
use App\Services\Messaging\RetryPublisherInterface;
use App\Services\Report\OrderReportService;
use App\Services\Report\SearchReportService;
use App\Services\Report\UserReportService;
use DateTimeImmutable;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class EventIngestionTest extends TestCase
{
    private const DATABASE = 'analytics_test';

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        $this->url = (string) getenv('TEST_CLICKHOUSE_URL');

        if ($this->url === '') {
            self::markTestSkipped('Set TEST_CLICKHOUSE_URL to run the ClickHouse tests.');
        }

        config()->set('clickhouse.url', $this->url);
        config()->set('clickhouse.database', self::DATABASE);
        config()->set('clickhouse.user', (string) getenv('TEST_CLICKHOUSE_USER'));
        config()->set('clickhouse.password', (string) getenv('TEST_CLICKHOUSE_PASSWORD'));

        $this->administer('DROP DATABASE IF EXISTS '.self::DATABASE);
        $this->administer('CREATE DATABASE '.self::DATABASE);
        $this->app->make(SchemaRepositoryInterface::class)->install();
    }

    protected function tearDown(): void
    {
        if ($this->url !== '') {
            $this->administer('DROP DATABASE IF EXISTS '.self::DATABASE);
        }

        parent::tearDown();
    }

    #[Test]
    public function events_of_all_three_sources_reach_the_reports_once(): void
    {
        $this->mock(RetryPublisherInterface::class, static function (MockInterface $mock): void {
            $mock->shouldNotReceive('scheduleRetry');
            $mock->shouldNotReceive('sendToDlq');
        });

        $order = ['orderId' => 'order-1', 'userId' => 7, 'totalMinor' => 2500, 'currency' => 'USD'];

        $this->consume('e1', 'user.registered', ['id' => 7], '2026-12-01 10:00:00.5+00');
        $this->consume('e2', 'order.created', $order, '2026-12-01 11:00:00+00');
        $this->consume('e3', 'order.paid', $order, '2026-12-02 11:00:00+00');
        $this->consume('e3', 'order.paid', $order, '2026-12-02 11:00:00+00');
        $this->consume('e4', 'search.performed', ['query' => ' Phone ', 'storeId' => 1, 'filters' => [], 'total' => 4], '2026-12-02T12:00:00.123456789Z');
        $this->consume('e5', 'search.performed', ['query' => 'unicorn', 'storeId' => 1, 'filters' => [], 'total' => 0], '2026-12-02T12:05:00Z');

        $items = $order + ['items' => [['productId' => 5, 'name' => 'Sofa', 'priceMinor' => 1250, 'quantity' => 2]]];
        $this->consume('e6', 'order.confirmed', $items, '2026-12-02 11:00:01+00');
        $this->consume('e7', 'order.shipped', $order, '2026-12-02 13:00:00+00');
        $this->consume('e8', 'stock.changed', ['productId' => 5, 'available' => 4], '2026-12-02 11:00:02+00');
        $this->consume('e9', 'product.updated', ['id' => 5, 'name' => 'Sofa', 'status' => 'active'], '2026-12-02 11:00:03+00');

        $period = new ReportPeriodDto(new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-02'), ReportInterval::Day);
        $users = $this->app->make(UserReportService::class)->execute($period);
        $orders = $this->app->make(OrderReportService::class)->execute($period);
        $search = $this->app->make(SearchReportService::class)->execute(new SearchReportQueryDto($period, 10));

        self::assertSame(1, $users->registrations);
        self::assertSame(1, $orders->funnel->created);
        self::assertSame(1, $orders->funnel->paid);
        self::assertSame(2500, $orders->revenue[0]->totalMinor);
        self::assertSame(2.0, $orders->delivery->hoursToShip);

        $window = new SalesWindowDto(new DateTimeImmutable('2026-12-01'), 30, 10);
        $products = $this->app->make(ProductRepositoryInterface::class);
        self::assertSame(2500, $products->topSellers($period, 10)[0]->revenueMinor);
        self::assertSame(60.0, $products->runningOut($window)[0]->daysLeft);

        $this->consume('e10', 'order.refunded', $order, '2026-12-02 14:00:00+00');
        $after = $this->app->make(OrderReportService::class)->execute($period);
        self::assertSame(0, $after->revenue[0]->netMinor);
        self::assertSame(1, $after->funnel->refunded);
        self::assertSame([], $products->topSellers($period, 10));
        self::assertSame(2, $search->searches);
        self::assertSame(1, $search->withoutResults);
        self::assertSame(['phone', 'unicorn'], array_column($search->topQueries, 'query'));
        self::assertSame(['unicorn'], array_column($search->queriesWithoutResults, 'query'));
    }

    private function consume(string $eventId, string $type, array $payload, string $occurredAt): void
    {
        $body = json_encode(
            ['eventId' => $eventId, 'type' => $type, 'occurredAt' => $occurredAt, 'version' => 1, 'payload' => $payload],
            JSON_THROW_ON_ERROR,
        );

        self::assertNull($this->app->make(ConsumedMessageHandler::class)->handle($body, []));
    }

    private function administer(string $statement): void
    {
        Http::withHeaders([
            'X-ClickHouse-User' => (string) getenv('TEST_CLICKHOUSE_USER'),
            'X-ClickHouse-Key' => (string) getenv('TEST_CLICKHOUSE_PASSWORD'),
        ])->withBody($statement, 'text/plain')->post($this->url)->throw();
    }
}
