<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\StockRepositoryInterface;

final class ReleaseExpiredReservationsService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly TransactionManagerInterface $transactionManager,
    ) {
    }

    public function execute(): int
    {
        return $this->transactionManager->transaction(function (): int {
            $expired = $this->stock->lockExpiredReservations();

            foreach ($expired as $reservation) {
                $this->release($reservation);
            }

            return count($expired);
        });
    }

    /** @param array{id: int, order_id: string, product_id: int, store_id: int, quantity: int} $reservation */
    private function release(array $reservation): void
    {
        $stock = $this->stock->adjustReserved($reservation['store_id'], $reservation['product_id'], -$reservation['quantity']);

        if ($stock === null) {
            return;
        }

        $this->stock->markReservationStatus($reservation['id'], 'expired');

        OutboxEvent::record('stock.changed', [
            'productId' => $reservation['product_id'],
            'storeId' => $reservation['store_id'],
            'quantity' => $stock->quantity,
            'reserved' => $stock->reserved,
            'available' => $stock->available(),
        ]);
    }
}
