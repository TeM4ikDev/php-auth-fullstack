<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\StockRepositoryInterface;

final class ReleaseStockService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly TransactionManagerInterface $transactionManager,
    ) {
    }

    public function execute(string $orderId, string $reason): void
    {
        $this->transactionManager->transaction(function () use ($orderId): void {
            // Уже released/expired или заказ никогда не резервировался в этом сервисе — no-op.
            foreach ($this->stock->lockReservationsByOrderId($orderId) as $reservation) {
                $this->releaseOne($reservation, 'released');
            }
        });
    }

    /** @param array{id: int, order_id: string, product_id: int, store_id: int, quantity: int} $reservation */
    private function releaseOne(array $reservation, string $newStatus): void
    {
        $stock = $this->stock->adjustReserved($reservation['store_id'], $reservation['product_id'], -$reservation['quantity']);

        if ($stock === null) {
            return;
        }

        $this->stock->markReservationStatus($reservation['id'], $newStatus);

        OutboxEvent::record('stock.changed', [
            'productId' => $reservation['product_id'],
            'storeId' => $reservation['store_id'],
            'quantity' => $stock->quantity,
            'reserved' => $stock->reserved,
            'available' => $stock->available(),
        ]);
    }
}
