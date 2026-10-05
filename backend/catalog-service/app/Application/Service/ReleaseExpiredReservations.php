<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Messaging\OutboxWriter;

final class ReleaseExpiredReservations
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly OutboxWriter $outbox,
    ) {
    }

    public function handle(): int
    {
        return $this->repository->transaction(function (): int {
            $now = date('Y-m-d H:i:s');

            $expired = $this->repository->lockForUpdate(
                Entity::StockReservation,
                [['status', '=', 'reserved'], ['expires_at', '<', $now]],
                ['product_id' => 'asc'],
            );

            foreach ($expired as $reservation) {
                $this->release($reservation, $now);
            }

            return count($expired);
        });
    }

    private function release(array $reservation, string $now): void
    {
        $productId = (int) $reservation['product_id'];
        $storeId = (int) $reservation['store_id'];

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
            'status' => 'expired',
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
