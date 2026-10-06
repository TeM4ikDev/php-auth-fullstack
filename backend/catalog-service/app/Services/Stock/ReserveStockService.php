<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use DateTimeImmutable;
use RuntimeException;

final class ReserveStockService
{
    private const RESERVATION_TTL_MINUTES = 30;

    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactionManager,
    ) {
    }

    /** @param list<array{productId: int, quantity: int}> $items */
    public function execute(string $orderId, int $storeId, array $items): void
    {
        if ($items === []) {
            return;
        }

        $this->transactionManager->transaction(function () use ($orderId, $storeId, $items): void {
            $productIds = array_map(static fn (array $item): int => $item['productId'], $items);
            sort($productIds);

            $storeIdsByProductId = $this->products->getStoreIdsByIds($productIds);

            foreach ($productIds as $productId) {
                if (!isset($storeIdsByProductId[$productId]) || $storeIdsByProductId[$productId] !== $storeId) {
                    // Не HTTP-контекст (вызывается из RabbitMQ-консьюмера) — abort() здесь неуместен,
                    // исключение ловит retry/DLQ-логика catalog:consume как любой Throwable.
                    throw new RuntimeException('Order contains products from a different store.');
                }
            }

            $stockRows = $this->stock->lockForUpdateByProductIds($storeId, $productIds);
            $stockByProductId = [];
            $availableByProductId = [];

            foreach ($stockRows as $row) {
                $stockByProductId[$row->productId] = $row;
                $availableByProductId[$row->productId] = StockMath::available($row->quantity, $row->reserved);
            }

            $requestedByProductId = [];

            foreach ($items as $item) {
                $requestedByProductId[$item['productId']] = $item['quantity'];
            }

            $shortages = StockMath::findShortages($availableByProductId, $requestedByProductId);

            if ($shortages !== []) {
                OutboxEvent::record('stock.reservation_failed', [
                    'orderId' => $orderId,
                    'storeId' => $storeId,
                    'reason' => 'insufficient_stock',
                    'shortages' => array_map(
                        static fn (int $productId, array $shortage): array => ['productId' => $productId, ...$shortage],
                        array_keys($shortages),
                        array_values($shortages),
                    ),
                ]);

                return;
            }

            $expiresAt = (new DateTimeImmutable('+' . self::RESERVATION_TTL_MINUTES . ' minutes'))->format('Y-m-d H:i:s');
            $now = date('Y-m-d H:i:s');
            $reservationRows = [];

            foreach ($items as $item) {
                $productId = $item['productId'];
                $quantity = $item['quantity'];
                $stockRow = $stockByProductId[$productId];

                $this->stock->adjustReserved($storeId, $productId, $quantity);

                $reservationRows[] = [
                    'order_id' => $orderId,
                    'product_id' => $productId,
                    'store_id' => $storeId,
                    'quantity' => $quantity,
                    'status' => 'reserved',
                    'expires_at' => $expiresAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                OutboxEvent::record('stock.changed', [
                    'productId' => $productId,
                    'storeId' => $storeId,
                    'quantity' => $stockRow->quantity,
                    'reserved' => $stockRow->reserved + $quantity,
                    'available' => StockMath::available($stockRow->quantity, $stockRow->reserved + $quantity),
                ]);
            }

            $this->stock->createReservations($reservationRows);

            OutboxEvent::record('stock.reserved', [
                'orderId' => $orderId,
                'storeId' => $storeId,
                'items' => $items,
                'expiresAt' => $expiresAt,
            ]);
        });
    }
}
