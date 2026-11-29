<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;

final class ReleaseExpiredReservationsService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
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

    private function release(array $reservation): void
    {
        $stock = $this->stock->adjustReserved($reservation['store_id'], $reservation['product_id'], -$reservation['quantity']);

        if ($stock === null) {
            return;
        }

        $this->stock->markReservationStatus($reservation['id'], 'expired');

        $this->outbox->record(OutboxEventDto::stockChanged($stock));
    }
}
