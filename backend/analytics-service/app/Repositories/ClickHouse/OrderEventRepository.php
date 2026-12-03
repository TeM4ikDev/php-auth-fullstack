<?php

declare(strict_types=1);

namespace App\Repositories\ClickHouse;

use App\Dto\Ingest\OrderEventDto;
use App\Dto\Report\FunnelDto;
use App\Dto\Report\OrderCountDto;
use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\RevenueDto;
use App\Enums\EventType;
use App\Repositories\Interfaces\OrderEventRepositoryInterface;

final class OrderEventRepository implements OrderEventRepositoryInterface
{
    private const TABLE = 'order_events';

    public function __construct(private readonly ClickHouseClient $client) {}

    public function save(OrderEventDto $event): void
    {
        $this->client->insert(self::TABLE, [
            'event_id' => $event->eventId,
            'event_type' => $event->type->value,
            'order_id' => $event->orderId,
            'user_id' => $event->userId,
            'total_minor' => $event->totalMinor,
            'currency' => $event->currency,
            'occurred_at' => $this->client->formatMoment($event->occurredAt),
        ]);
    }

    public function countByPeriodAndType(ReportPeriodDto $period): array
    {
        $bucket = $this->client->bucket($period->interval);

        $rows = $this->client->select(
            "SELECT {$bucket} AS period, event_type, uniqExact(order_id) AS total FROM order_events FINAL
             WHERE occurred_at >= {from:DateTime64(6, 'UTC')} AND occurred_at < {until:DateTime64(6, 'UTC')}
             GROUP BY period, event_type ORDER BY period, event_type",
            $this->client->rangeParameters($period),
        );

        return array_map(
            static fn (array $row): OrderCountDto => new OrderCountDto(
                (string) $row['period'],
                EventType::from((string) $row['event_type']),
                (int) $row['total'],
            ),
            $rows,
        );
    }

    public function revenueByPeriod(ReportPeriodDto $period): array
    {
        $bucket = $this->client->bucket($period->interval);

        $rows = $this->client->select(
            "SELECT {$bucket} AS period, currency, uniqExact(order_id) AS orders, sum(total_minor) AS total FROM order_events FINAL
             WHERE occurred_at >= {from:DateTime64(6, 'UTC')} AND occurred_at < {until:DateTime64(6, 'UTC')}
             AND event_type = {paid:String}
             GROUP BY period, currency ORDER BY period, currency",
            $this->client->rangeParameters($period) + ['paid' => EventType::OrderPaid->value],
        );

        return array_map(
            static fn (array $row): RevenueDto => new RevenueDto(
                (string) $row['period'],
                (string) $row['currency'],
                (int) $row['orders'],
                (int) $row['total'],
            ),
            $rows,
        );
    }

    public function funnel(ReportPeriodDto $period): FunnelDto
    {
        $rows = $this->client->select(
            "SELECT count() AS created, sum(was_paid) AS paid, sum(was_completed) AS completed,
                    sum(was_cancelled) AS cancelled, sum(was_declined) AS declined
             FROM (
                 SELECT order_id,
                        max(event_type = {paid:String}) AS was_paid,
                        max(event_type = {completed:String}) AS was_completed,
                        max(event_type = {cancelled:String}) AS was_cancelled,
                        max(event_type = {declined:String}) AS was_declined
                 FROM order_events FINAL
                 GROUP BY order_id
                 HAVING countIf(event_type = {created:String}
                     AND occurred_at >= {from:DateTime64(6, 'UTC')} AND occurred_at < {until:DateTime64(6, 'UTC')}) > 0
             )",
            $this->client->rangeParameters($period) + [
                'created' => EventType::OrderCreated->value,
                'paid' => EventType::OrderPaid->value,
                'completed' => EventType::OrderCompleted->value,
                'cancelled' => EventType::OrderCancelled->value,
                'declined' => EventType::OrderPaymentFailed->value,
            ],
        );

        $row = $rows[0] ?? [];

        return new FunnelDto(
            (int) ($row['created'] ?? 0),
            (int) ($row['paid'] ?? 0),
            (int) ($row['completed'] ?? 0),
            (int) ($row['cancelled'] ?? 0),
            (int) ($row['declined'] ?? 0),
        );
    }
}
