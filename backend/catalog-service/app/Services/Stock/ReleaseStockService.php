<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;

final class ReleaseStockService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
    ) {
    }

    public function execute(string $orderId, string $reason): void
    {
        $this->transactionManager->transaction(function () use ($orderId): void {
            foreach ($this->stock->lockReservationsByOrderId($orderId) as $reservation) {
                $this->releaseOne($reservation, 'released');
            }
        });
    }

    private function releaseOne(array $reservation, string $newStatus): void
    {
        $stock = $this->stock->adjustReserved($reservation['store_id'], $reservation['product_id'], -$reservation['quantity']);

        if ($stock === null) {
            return;
        }

        $this->stock->markReservationStatus($reservation['id'], $newStatus);

        $this->outbox->record(OutboxEventDto::stockChanged($stock));
    }
}
