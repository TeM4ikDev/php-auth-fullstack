<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Dto\Auth\ActorDto;
use App\Dto\Order\CreateOrderDto;
use App\Dto\Order\OrderLineDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\Payment\PaymentIntentDto;
use App\Dto\Payment\PaymentIntentRequestDto;
use App\Dto\Payment\PaymentWebhookDto;
use App\Dto\Payment\StripeWebhookDto;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Services\Messaging\ConsumedMessageHandler;
use App\Services\Messaging\RabbitMqConnectionFactory;
use App\Services\Messaging\RelayOutboxService;
use App\Services\Messaging\RetryPublisherInterface;
use App\Services\Order\CreateOrderService;
use App\Services\Payment\HandleStripeWebhookService;
use App\Services\Payment\PaymentGatewayInterface;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class SagaIntegrationTest extends TestCase
{
    use DatabaseMigrations;

    private const EXCHANGE = 'order_test_events';

    private const QUEUE = 'order_test_queue';

    protected function setUp(): void
    {
        if ((string) getenv('TEST_DB_HOST') === '') {
            self::markTestSkipped('Set TEST_DB_HOST, TEST_REDIS_HOST and TEST_RABBITMQ_HOST to run the saga tests.');
        }

        parent::setUp();

        $this->mock(RetryPublisherInterface::class, static function (MockInterface $mock): void {
            $mock->shouldNotReceive('scheduleRetry', 'sendToDlq');
        });
    }

    protected function beforeRefreshingDatabase(): void
    {
        config()->set('database.connections.pgsql.host', getenv('TEST_DB_HOST'));
        config()->set('database.connections.pgsql.port', getenv('TEST_DB_PORT') ?: '5432');
        config()->set('database.connections.pgsql.database', getenv('TEST_DB_DATABASE') ?: 'orders_test');
        config()->set('database.connections.pgsql.username', getenv('TEST_DB_USERNAME') ?: 'orders');
        config()->set('database.connections.pgsql.password', getenv('TEST_DB_PASSWORD'));
        config()->set('database.redis.default.host', getenv('TEST_REDIS_HOST'));
        config()->set('rabbitmq.host', getenv('TEST_RABBITMQ_HOST'));
        config()->set('rabbitmq.exchange', self::EXCHANGE);
    }

    #[Test]
    public function an_order_goes_through_the_saga_once_even_when_everything_is_delivered_twice(): void
    {
        $this->mockPaymentGateway();

        $channel = $this->app->make(RabbitMqConnectionFactory::class)->create()->channel();
        $channel->exchange_declare(self::EXCHANGE, 'topic', false, true, false);
        $channel->queue_declare(self::QUEUE, false, false, false, true);
        $channel->queue_bind(self::QUEUE, self::EXCHANGE, '#');

        $this->consume('product.created', [
            'id' => 1, 'storeId' => 1, 'name' => 'Sofa', 'priceMinor' => 2500, 'currency' => 'USD', 'status' => 'active',
        ]);

        $key = (string) Str::uuid();
        $first = $this->placeOrder($key);
        $second = $this->placeOrder($key);

        self::assertSame($first->id, $second->id);
        self::assertSame(5000, $first->totalMinor);

        $reserved = (string) Str::uuid();
        $payload = ['orderId' => $first->id, 'expiresAt' => gmdate('Y-m-d H:i:s', time() + 1800)];
        $this->consume('stock.reserved', $payload, $reserved);
        $this->consume('stock.reserved', $payload, $reserved);

        self::assertSame(OrderStatus::PaymentPending, $this->reload($first->id)->status);

        $webhook = new StripeWebhookDto('pi_'.$first->id, 'unused');
        $this->app->make(HandleStripeWebhookService::class)->execute($webhook);
        $this->app->make(HandleStripeWebhookService::class)->execute($webhook);

        $paid = $this->reload($first->id);
        self::assertSame(OrderStatus::Confirmed, $paid->status);
        self::assertSame(['placed', 'paid'], array_map(static fn ($entry): string => $entry->stage->value, $paid->history));

        self::assertSame(3, $this->app->make(RelayOutboxService::class)->execute());
        self::assertSame(0, $this->app->make(RelayOutboxService::class)->execute());

        $published = [];

        while (($message = $channel->basic_get(self::QUEUE, true)) !== null) {
            $published[] = $message->getRoutingKey();
        }

        self::assertSame(['order.created', 'order.paid', 'order.confirmed'], $published);

        $channel->exchange_delete(self::EXCHANGE);
    }

    #[Test]
    public function an_order_is_not_saved_without_its_event(): void
    {
        $this->consume('product.created', [
            'id' => 1, 'storeId' => 1, 'name' => 'Sofa', 'priceMinor' => 2500, 'currency' => 'USD', 'status' => 'active',
        ]);
        $this->mock(OutboxRepositoryInterface::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('record')->andThrow(new RuntimeException('outbox is unavailable'));
        });
        $this->mock(PaymentGatewayInterface::class);

        try {
            $this->placeOrder((string) Str::uuid());
            self::fail('The order was placed without its event.');
        } catch (RuntimeException $e) {
            self::assertSame('outbox is unavailable', $e->getMessage());
        }

        self::assertSame(0, DB::table('orders')->count());
        self::assertSame(0, DB::table('order_history')->count());
    }

    private function mockPaymentGateway(): void
    {
        $this->mock(PaymentGatewayInterface::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('createIntent')->once()
                ->andReturnUsing(static fn (PaymentIntentRequestDto $request): PaymentIntentDto => new PaymentIntentDto('pi_'.$request->orderId, 'secret'));
            $mock->shouldReceive('parseWebhook')->andReturnUsing(
                static fn (StripeWebhookDto $webhook): PaymentWebhookDto => new PaymentWebhookDto('evt_paid', 'payment_intent.succeeded', $webhook->payload, null, new DateTimeImmutable),
            );
            $mock->shouldNotReceive('refund');
        });
    }

    private function placeOrder(string $key): OrderResponseDto
    {
        return $this->app->make(CreateOrderService::class)->execute(
            new CreateOrderDto(new ActorDto(7, 'buyer@example.com', UserRole::Customer), $key, [new OrderLineDto(1, 2)]),
        );
    }

    private function reload(string $orderId): OrderResponseDto
    {
        $order = $this->app->make(OrderRepositoryInterface::class)->getById($orderId);
        self::assertNotNull($order);

        return $order;
    }

    private function consume(string $type, array $payload, ?string $eventId = null): void
    {
        $body = json_encode([
            'eventId' => $eventId ?? (string) Str::uuid(),
            'type' => $type,
            'occurredAt' => gmdate('Y-m-d H:i:s').'+00',
            'version' => 1,
            'payload' => $payload,
        ], JSON_THROW_ON_ERROR);

        self::assertNull($this->app->make(ConsumedMessageHandler::class)->handle($body, []));
    }
}
