<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Stock\StockReservationResponseDto;
use App\Enums\ReservationStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class ReleaseExpiredReservationsService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(): int
    {
        $expired = $this->transactionManager->transaction(function (): array {
            $reservations = $this->stock->lockExpiredReservations();

            foreach ($reservations as $reservation) {
                $this->release($reservation);
            }

            return $reservations;
        });

        foreach ($expired as $reservation) {
            $this->cache->products($reservation->storeId)->flush();
        }

        return count($expired);
    }

    private function release(StockReservationResponseDto $reservation): void
    {
        $stock = $this->stock->adjustReserved($reservation->storeId, $reservation->productId, -$reservation->quantity);

        if ($stock === null) {
            return;
        }

        $this->stock->markReservationStatus($reservation->id, ReservationStatus::Expired);
        $this->outbox->record(OutboxEventDto::stockChanged($stock));
    }
}
