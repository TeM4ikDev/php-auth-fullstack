<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Dto\Report\ConversionResponseDto;
use App\Dto\Report\CurrencyRevenueResponseDto;
use App\Dto\Report\FunnelDto;
use App\Dto\Report\OrderPointResponseDto;
use App\Dto\Report\OrderReportResponseDto;
use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\RevenueDto;
use App\Enums\EventType;
use App\Repositories\Interfaces\OrderEventRepositoryInterface;

final class OrderReportService
{
    private const RATIO_PRECISION = 4;

    public function __construct(
        private readonly OrderEventRepositoryInterface $orderEvents,
        private readonly PeriodBuckets $buckets,
    ) {}

    public function execute(ReportPeriodDto $period): OrderReportResponseDto
    {
        $keys = $this->buckets->keys($period);
        $funnel = $this->orderEvents->funnel($period);
        $revenue = $this->orderEvents->revenueByPeriod($period);

        return new OrderReportResponseDto(
            $period,
            $funnel,
            $this->conversion($funnel),
            $this->totals($revenue),
            $this->series($keys, $this->orderEvents->countByPeriodAndType($period), $revenue),
            $this->orderEvents->deliverySpeed($period),
        );
    }

    private function conversion(FunnelDto $funnel): ConversionResponseDto
    {
        return new ConversionResponseDto(
            $this->ratio($funnel->paid, $funnel->created),
            $this->ratio($funnel->completed, $funnel->paid),
            $this->ratio($funnel->completed, $funnel->created),
            $this->ratio($funnel->cancelled, $funnel->created),
        );
    }

    private function ratio(int $part, int $whole): ?float
    {
        return $whole === 0 ? null : round($part / $whole, self::RATIO_PRECISION);
    }

    private function totals(array $revenue): array
    {
        $byCurrency = [];

        foreach ($revenue as $row) {
            assert($row instanceof RevenueDto);
            $byCurrency[$row->currency]['orders'] = ($byCurrency[$row->currency]['orders'] ?? 0) + $row->orders;
            $byCurrency[$row->currency]['total'] = ($byCurrency[$row->currency]['total'] ?? 0) + $row->totalMinor;
            $byCurrency[$row->currency]['refundedOrders'] = ($byCurrency[$row->currency]['refundedOrders'] ?? 0) + $row->refundedOrders;
            $byCurrency[$row->currency]['refunded'] = ($byCurrency[$row->currency]['refunded'] ?? 0) + $row->refundedMinor;
        }

        $totals = [];

        foreach ($byCurrency as $currency => $sum) {
            $totals[] = new CurrencyRevenueResponseDto(
                $currency,
                $sum['orders'],
                $sum['total'],
                (int) round($sum['total'] / max(1, $sum['orders'])),
                $sum['refundedOrders'],
                $sum['refunded'],
                $sum['total'] - $sum['refunded'],
            );
        }

        return $totals;
    }

    private function series(array $keys, array $counts, array $revenue): array
    {
        $byPeriod = [];

        foreach ($counts as $row) {
            $byPeriod[$row->period][$row->type->value] = $row->count;
        }

        $money = [];

        foreach ($revenue as $row) {
            $money[$row->period][] = ['currency' => $row->currency, 'totalMinor' => $row->totalMinor, 'refundedMinor' => $row->refundedMinor];
        }

        return array_map(
            static fn (string $key): OrderPointResponseDto => new OrderPointResponseDto(
                $key,
                $byPeriod[$key][EventType::OrderCreated->value] ?? 0,
                $byPeriod[$key][EventType::OrderPaid->value] ?? 0,
                $byPeriod[$key][EventType::OrderCompleted->value] ?? 0,
                $byPeriod[$key][EventType::OrderCancelled->value] ?? 0,
                $byPeriod[$key][EventType::OrderPaymentFailed->value] ?? 0,
                $money[$key] ?? [],
            ),
            $keys,
        );
    }
}
