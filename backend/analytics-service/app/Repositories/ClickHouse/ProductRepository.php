<?php

declare(strict_types=1);

namespace App\Repositories\ClickHouse;

use App\Dto\Ingest\OrderItemsDto;
use App\Dto\Ingest\ProductNameDto;
use App\Dto\Ingest\StockLevelDto;
use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\RunningOutResponseDto;
use App\Dto\Report\SalesWindowDto;
use App\Dto\Report\TopProductResponseDto;
use App\Enums\EventType;
use App\Infrastructure\ClickHouse\ClickHouseClient;
use App\Repositories\Interfaces\ProductRepositoryInterface;

final class ProductRepository implements ProductRepositoryInterface
{
    public function __construct(private readonly ClickHouseClient $client) {}

    public function saveOrderItems(OrderItemsDto $items): void
    {
        foreach ($items->lines as $line) {
            $this->client->insert('order_items', [
                'event_id' => $items->eventId,
                'order_id' => $items->orderId,
                'product_id' => $line->productId,
                'name' => $line->name,
                'quantity' => $line->quantity,
                'price_minor' => $line->priceMinor,
                'currency' => $items->currency,
                'occurred_at' => $this->client->formatMoment($items->occurredAt),
            ]);
        }
    }

    public function saveStock(StockLevelDto $stock): void
    {
        $this->client->insert('stock_levels', [
            'product_id' => $stock->productId,
            'available' => $stock->available,
            'version' => $this->client->formatMoment($stock->occurredAt),
        ]);
    }

    public function saveName(ProductNameDto $product): void
    {
        $this->client->insert('catalog_products', [
            'product_id' => $product->productId,
            'name' => $product->name,
            'removed' => (int) $product->removed,
            'version' => $this->client->formatMoment($product->occurredAt),
        ]);
    }

    public function topSellers(ReportPeriodDto $period, int $limit): array
    {
        $rows = $this->client->select(
            "SELECT product_id, argMax(name, occurred_at) AS title, currency, sum(quantity) AS units,
                    sum(quantity * price_minor) AS revenue
             FROM order_items FINAL
             WHERE occurred_at >= {from:DateTime64(6, 'UTC')} AND occurred_at < {until:DateTime64(6, 'UTC')}
             AND order_id NOT IN (SELECT order_id FROM order_events FINAL WHERE event_type = {refunded:String})
             GROUP BY product_id, currency ORDER BY revenue DESC, product_id LIMIT {limit:UInt32}",
            $this->client->rangeParameters($period) + ['refunded' => EventType::OrderRefunded->value, 'limit' => $limit],
        );

        return array_map(
            static fn (array $row): TopProductResponseDto => new TopProductResponseDto(
                (int) $row['product_id'],
                (string) $row['title'],
                (string) $row['currency'],
                (int) $row['units'],
                (int) $row['revenue'],
            ),
            $rows,
        );
    }

    public function runningOut(SalesWindowDto $window): array
    {
        $rows = $this->client->select(
            "SELECT sales.product_id AS product_id, products.name AS title, stock.available AS available, sales.units AS units,
                    round(stock.available / (sales.units / {days:UInt32}), 1) AS days_left
             FROM (
                 SELECT product_id, sum(quantity) AS units FROM order_items FINAL
                 WHERE occurred_at >= {since:DateTime64(6, 'UTC')}
                 AND order_id NOT IN (SELECT order_id FROM order_events FINAL WHERE event_type = {refunded:String})
                 GROUP BY product_id
             ) AS sales
             INNER JOIN (SELECT product_id, available FROM stock_levels FINAL) AS stock ON stock.product_id = sales.product_id
             INNER JOIN (SELECT product_id, name, removed FROM catalog_products FINAL) AS products ON products.product_id = sales.product_id
             WHERE products.removed = 0
             ORDER BY days_left, product_id LIMIT {limit:UInt32}",
            [
                'since' => $this->client->formatMoment($window->since),
                'days' => $window->days,
                'refunded' => EventType::OrderRefunded->value,
                'limit' => $window->limit,
            ],
        );

        return array_map(
            static fn (array $row): RunningOutResponseDto => new RunningOutResponseDto(
                (int) $row['product_id'],
                (string) $row['title'],
                (int) $row['available'],
                (int) $row['units'],
                (float) $row['days_left'],
            ),
            $rows,
        );
    }
}
