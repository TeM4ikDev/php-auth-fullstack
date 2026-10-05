<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Exception\CrossStoreOrderException;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Domain\Stock\StockMath;
use App\Infrastructure\Messaging\OutboxWriter;

/**
 * Идемпотентность (processed_events) — забота вызывающего консьюмера (этап 9), не этого сервиса:
 * handle() должен вызываться внутри ТОЙ ЖЕ транзакции, что и отметка eventId обработанным
 * (вложенная транзакция через SAVEPOINT), чтобы оба изменения коммитились или откатывались вместе.
 */
final class ReserveStock
{
    private const RESERVATION_TTL_MINUTES = 30;

    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly OutboxWriter $outbox,
    ) {
    }

    /** @param list<array{productId: int, quantity: int}> $items */
    public function handle(string $orderId, int $storeId, array $items): void
    {
        if ($items === []) {
            return;
        }

        $this->repository->transaction(function () use ($orderId, $storeId, $items): void {
            $productIds = array_map(static fn (array $item): int => $item['productId'], $items);
            sort($productIds);

            $products = $this->repository->findBy(Entity::Product, [['id', 'IN', $productIds]]);
            $productsById = [];

            foreach ($products as $product) {
                $productsById[(int) $product['id']] = $product;
            }

            foreach ($productIds as $productId) {
                if (!isset($productsById[$productId]) || (int) $productsById[$productId]['store_id'] !== $storeId) {
                    throw new CrossStoreOrderException();
                }
            }

            $stockRows = $this->repository->lockForUpdate(
                Entity::Stock,
                [['store_id', '=', $storeId], ['product_id', 'IN', $productIds]],
                ['product_id' => 'asc'],
            );

            $stockByProductId = [];
            $availableByProductId = [];

            foreach ($stockRows as $row) {
                $productId = (int) $row['product_id'];
                $stockByProductId[$productId] = $row;
                $availableByProductId[$productId] = StockMath::available((int) $row['quantity'], (int) $row['reserved']);
            }

            $requestedByProductId = [];

            foreach ($items as $item) {
                $requestedByProductId[$item['productId']] = $item['quantity'];
            }

            $shortages = StockMath::findShortages($availableByProductId, $requestedByProductId);

            if ($shortages !== []) {
                $this->outbox->append('stock.reservation_failed', [
                    'orderId' => $orderId,
                    'storeId' => $storeId,
                    'reason' => 'insufficient_stock',
                    'shortages' => array_map(
                        static fn (int $productId, array $s): array => ['productId' => $productId, ...$s],
                        array_keys($shortages),
                        array_values($shortages),
                    ),
                ]);

                return;
            }

            $expiresAt = (new \DateTimeImmutable('+' . self::RESERVATION_TTL_MINUTES . ' minutes'))->format('Y-m-d H:i:s');
            $now = date('Y-m-d H:i:s');

            foreach ($items as $item) {
                $productId = $item['productId'];
                $quantity = $item['quantity'];
                $stockRow = $stockByProductId[$productId];

                $this->repository->updateBy(Entity::Stock, [
                    ['product_id', '=', $productId], ['store_id', '=', $storeId],
                ], [
                    'reserved' => (int) $stockRow['reserved'] + $quantity,
                    'updated_at' => $now,
                ]);

                $this->repository->insert(Entity::StockReservation, [
                    'order_id' => $orderId,
                    'product_id' => $productId,
                    'store_id' => $storeId,
                    'quantity' => $quantity,
                    'status' => 'reserved',
                    'expires_at' => $expiresAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $this->outbox->append('stock.changed', [
                    'productId' => $productId,
                    'storeId' => $storeId,
                    'quantity' => (int) $stockRow['quantity'],
                    'reserved' => (int) $stockRow['reserved'] + $quantity,
                    'available' => StockMath::available((int) $stockRow['quantity'], (int) $stockRow['reserved'] + $quantity),
                ]);
            }

            $this->outbox->append('stock.reserved', [
                'orderId' => $orderId,
                'storeId' => $storeId,
                'items' => $items,
                'expiresAt' => $expiresAt,
            ]);
        });
    }
}
