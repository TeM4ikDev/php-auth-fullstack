<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Report\DeliverySpeedDto;
use App\Dto\Report\FunnelDto;
use App\Dto\Report\OrderCountDto;
use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\RevenueDto;
use App\Enums\EventType;
use App\Enums\ReportInterval;
use App\Exceptions\InvalidReportPeriodException;
use App\Repositories\Interfaces\OrderEventRepositoryInterface;
use App\Services\Report\OrderReportService;
use App\Services\Report\PeriodBuckets;
use DateTimeImmutable;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OrderReportServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function it_builds_conversion_revenue_and_a_series_without_gaps(): void
    {
        $repository = Mockery::mock(OrderEventRepositoryInterface::class);
        $repository->shouldReceive('funnel')->andReturn(new FunnelDto(8, 4, 1, 2, 1));
        $repository->shouldReceive('revenueByPeriod')->andReturn([
            new RevenueDto('2026-12-01', 'USD', 1, 1000),
            new RevenueDto('2026-12-03', 'USD', 3, 2000, 1, 500),
        ]);
        $repository->shouldReceive('deliverySpeed')->andReturn(new DeliverySpeedDto);
        $repository->shouldReceive('countByPeriodAndType')->andReturn([
            new OrderCountDto('2026-12-01', EventType::OrderCreated, 5),
            new OrderCountDto('2026-12-03', EventType::OrderPaid, 3),
        ]);

        $report = (new OrderReportService($repository, new PeriodBuckets))->execute($this->period('2026-12-01', '2026-12-03'));

        self::assertSame(0.5, $report->conversion->createdToPaid);
        self::assertSame(0.25, $report->conversion->paidToCompleted);
        self::assertSame(3000, $report->revenue[0]->totalMinor);
        self::assertSame(750, $report->revenue[0]->averageMinor);
        self::assertSame(2500, $report->revenue[0]->netMinor);
        self::assertSame(['2026-12-01', '2026-12-02', '2026-12-03'], array_column($report->series, 'period'));
        self::assertSame([5, 0, 0], array_column($report->series, 'created'));
        self::assertSame([], $report->series[1]->revenue);
    }

    #[Test]
    public function weeks_and_months_start_on_their_first_day(): void
    {
        $buckets = new PeriodBuckets;

        self::assertSame(['2026-11-30', '2026-12-07'], $buckets->keys($this->period('2026-12-03', '2026-12-08', ReportInterval::Week)));
        self::assertSame(['2026-11-01', '2026-12-01'], $buckets->keys($this->period('2026-11-30', '2026-12-01', ReportInterval::Month)));
    }

    #[Test]
    public function a_period_that_ends_before_it_starts_is_rejected(): void
    {
        $this->expectException(InvalidReportPeriodException::class);

        (new PeriodBuckets)->keys($this->period('2026-12-03', '2026-12-01'));
    }

    private function period(string $from, string $to, ReportInterval $interval = ReportInterval::Day): ReportPeriodDto
    {
        return new ReportPeriodDto(new DateTimeImmutable($from), new DateTimeImmutable($to), $interval);
    }
}
