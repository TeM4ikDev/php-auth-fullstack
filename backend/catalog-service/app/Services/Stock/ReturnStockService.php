<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Stock\StockReservationResponseDto;
use App\Dto\Stock\StockResponseDto;
use App\Enums\ReservationStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class ReturnStockService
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
            $this->stock->markOrderReleased($orderId);

            foreach ($this->stock->lockReservationsByOrderId($orderId) as $reservation) {
                $this->finish(
                    $reservation,
                    $this->stock->adjustReserved($reservation->storeId, $reservation->productId, -$reservation->quantity),
                    ReservationStatus::Released,
                );
            }

            foreach ($this->stock->lockCommittedReservations($orderId) as $reservation) {
                $this->finish(
                    $reservation,
                    $this->stock->returnQuantity($reservation->storeId, $reservation->productId, $reservation->quantity),
                    ReservationStatus::Returned,
                );
            }
        });
    }

    private function finish(StockReservationResponseDto $reservation, ?StockResponseDto $stock, ReservationStatus $status): void
    {
        if ($stock === null) {
            return;
        }

        $this->stock->markReservationStatus($reservation->id, $status);
        $this->outbox->record(OutboxEventDto::stockChanged($stock));
        $this->transactionManager->afterCommit(fn () => $this->cache->products($reservation->storeId)->flush());
    }
}
