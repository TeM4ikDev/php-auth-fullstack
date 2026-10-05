<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Messaging\OutboxWriter;

final class ReleaseStock
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly OutboxWriter $outbox,
    ) {
    }

    public function handle(string $orderId, string $reason): void
    {
        $this->repository->transaction(function () use ($orderId): void {
            $reservations = $this->repository->lockForUpdate(
                Entity::StockReservation,
                [['order_id', '=', $orderId], ['status', '=', 'reserved']],
                ['product_id' => 'asc'],
            );

            // Уже released/expired или заказ никогда не резервировался в этом сервисе — no-op.
            foreach ($reservations as $reservation) {
                $this->releaseOne($reservation, 'released');
            }
        });
    }

    private function releaseOne(array $reservation, string $newStatus): void
    {
        $productId = (int) $reservation['product_id'];
        $storeId = (int) $reservation['store_id'];
        $now = date('Y-m-d H:i:s');

        $stockRows = $this->repository->lockForUpdate(Entity::Stock, [
            ['product_id', '=', $productId], ['store_id', '=', $storeId],
        ]);

        if ($stockRows === []) {
            return;
        }

        $stock = $stockRows[0];
        $newReserved = max(0, (int) $stock['reserved'] - (int) $reservation['quantity']);

        $this->repository->updateBy(Entity::Stock, [
            ['product_id', '=', $productId], ['store_id', '=', $storeId],
        ], [
            'reserved' => $newReserved,
            'updated_at' => $now,
        ]);

        $this->repository->update(Entity::StockReservation, (int) $reservation['id'], [
            'status' => $newStatus,
            'updated_at' => $now,
        ]);

        $this->outbox->append('stock.changed', [
            'productId' => $productId,
            'storeId' => $storeId,
            'quantity' => (int) $stock['quantity'],
            'reserved' => $newReserved,
            'available' => (int) $stock['quantity'] - $newReserved,
        ]);
    }
}
