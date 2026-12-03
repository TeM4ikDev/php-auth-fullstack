<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Stock\StockReservationResponseDto;
use App\Enums\ReservationStatus;
use App\Exceptions\ReservationNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class CommitStockService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(string $orderId): void
    {
        $this->transactionManager->transaction(function () use ($orderId): void {
            $reservations = $this->stock->lockReservationsByOrderId($orderId);

            if ($reservations === [] && ! $this->stock->hasCommittedReservations($orderId) && ! $this->stock->isOrderReleased($orderId)) {
                throw new ReservationNotFoundException($orderId);
            }

            foreach ($reservations as $reservation) {
                $this->commit($reservation);
            }
        });
    }

    private function commit(StockReservationResponseDto $reservation): void
    {
        $stock = $this->stock->consumeReserved($reservation->storeId, $reservation->productId, $reservation->quantity);

        if ($stock === null) {
            return;
        }

        $this->stock->markReservationStatus($reservation->id, ReservationStatus::Committed);
        $this->outbox->record(OutboxEventDto::stockChanged($stock));
        $this->transactionManager->afterCommit(fn () => $this->cache->products($reservation->storeId)->flush());
    }
}
