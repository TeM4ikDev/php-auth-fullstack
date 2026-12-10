<?php

declare(strict_types=1);

namespace App\Repositories\ClickHouse;

use App\Dto\Ingest\OrderEventDto;
use App\Dto\Report\DeliverySpeedDto;
use App\Dto\Report\FunnelDto;
use App\Dto\Report\OrderCountDto;
use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\RevenueDto;
use App\Enums\EventType;
use App\Infrastructure\ClickHouse\ClickHouseClient;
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
            "SELECT {$bucket} AS period, currency,
                    uniqExactIf(order_id, event_type = {paid:String}) AS orders,
                    sumIf(total_minor, event_type = {paid:String}) AS total,
                    uniqExactIf(order_id, event_type = {refunded:String}) AS refunded_orders,
                    sumIf(total_minor, event_type = {refunded:String}) AS refunded_total
             FROM order_events FINAL
             WHERE occurred_at >= {from:DateTime64(6, 'UTC')} AND occurred_at < {until:DateTime64(6, 'UTC')}
             AND event_type IN ({paid:String}, {refunded:String})
             AND order_id IN (SELECT order_id FROM order_events FINAL WHERE event_type = {paid:String})
             GROUP BY period, currency ORDER BY period, currency",
            $this->client->rangeParameters($period) + ['paid' => EventType::OrderPaid->value, 'refunded' => EventType::OrderRefunded->value],
        );

        return array_map(
            static fn (array $row): RevenueDto => new RevenueDto(
                (string) $row['period'],
                (string) $row['currency'],
                (int) $row['orders'],
                (int) $row['total'],
                (int) $row['refunded_orders'],
                (int) $row['refunded_total'],
            ),
            $rows,
        );
    }

    public function deliverySpeed(ReportPeriodDto $period): DeliverySpeedDto
    {
        $rows = $this->client->select(
            "SELECT countIf(has_paid AND has_shipped) AS shipped,
                    avgIf(dateDiff('second', paid_at, shipped_at), has_paid AND has_shipped) AS to_ship,
                    countIf(has_shipped AND has_delivered) AS delivered,
                    avgIf(dateDiff('second', shipped_at, delivered_at), has_shipped AND has_delivered) AS to_deliver
             FROM (
                 SELECT order_id,
                        countIf(event_type = {paid:String}) > 0 AS has_paid,
                        countIf(event_type = {shipped:String}) > 0 AS has_shipped,
                        countIf(event_type = {completed:String}) > 0 AS has_delivered,
                        minIf(occurred_at, event_type = {paid:String}) AS paid_at,
                        minIf(occurred_at, event_type = {shipped:String}) AS shipped_at,
                        minIf(occurred_at, event_type = {completed:String}) AS delivered_at
                 FROM order_events FINAL
                 GROUP BY order_id
                 HAVING countIf(event_type = {shipped:String}
                     AND occurred_at >= {from:DateTime64(6, 'UTC')} AND occurred_at < {until:DateTime64(6, 'UTC')}) > 0
             )",
            $this->client->rangeParameters($period) + [
                'paid' => EventType::OrderPaid->value,
                'shipped' => EventType::OrderShipped->value,
                'completed' => EventType::OrderCompleted->value,
            ],
        );

        $row = $rows[0] ?? [];
        $hours = static fn (mixed $seconds): ?float => is_numeric($seconds) ? round((float) $seconds / 3600, 2) : null;

        return new DeliverySpeedDto(
            (int) ($row['shipped'] ?? 0),
            $hours($row['to_ship'] ?? null),
            (int) ($row['delivered'] ?? 0),
            $hours($row['to_deliver'] ?? null),
        );
    }

    public function funnel(ReportPeriodDto $period): FunnelDto
    {
        $rows = $this->client->select(
            "SELECT count() AS created, sum(was_paid) AS paid, sum(was_completed) AS completed,
                    sum(was_cancelled) AS cancelled, sum(was_declined) AS declined, sum(was_refunded) AS refunded
             FROM (
                 SELECT order_id,
                        max(event_type = {paid:String}) AS was_paid,
                        max(event_type = {completed:String}) AS was_completed,
                        max(event_type = {cancelled:String}) AS was_cancelled,
                        max(event_type = {declined:String}) AS was_declined,
                        max(event_type = {refunded:String}) AS was_refunded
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
                'refunded' => EventType::OrderRefunded->value,
            ],
        );

        $row = $rows[0] ?? [];

        return new FunnelDto(
            (int) ($row['created'] ?? 0),
            (int) ($row['paid'] ?? 0),
            (int) ($row['completed'] ?? 0),
            (int) ($row['cancelled'] ?? 0),
            (int) ($row['declined'] ?? 0),
            (int) ($row['refunded'] ?? 0),
        );
    }
}
