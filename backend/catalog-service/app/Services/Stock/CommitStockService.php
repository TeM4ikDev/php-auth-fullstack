<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Stock\StockReservationResponseDto;
use App\Dto\Stock\StockResponseDto;
use App\Enums\EventType;
use App\Enums\ReservationStatus;
use App\Exceptions\ReservationNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class CommitStockService
{
    private const SHORTAGE_REASON = 'insufficient_stock';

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

            if ($reservations !== []) {
                foreach ($reservations as $reservation) {
                    $this->commit($reservation);
                }

                return;
            }

            if ($this->stock->hasCommittedReservations($orderId) || $this->stock->isOrderReleased($orderId)) {
                return;
            }

            $expired = $this->stock->lockExpiredReservationsByOrderId($orderId);

            if ($expired === []) {
                throw new ReservationNotFoundException($orderId);
            }

            $this->commitExpired($orderId, $expired);
        });
    }

    private function commitExpired(string $orderId, array $reservations): void
    {
        foreach ($reservations as $reservation) {
            if ($this->availableFor($reservation) < $reservation->quantity) {
                $this->outbox->record(new OutboxEventDto(EventType::StockCommitFailed, [
                    'orderId' => $orderId,
                    'storeId' => $reservation->storeId,
                    'reason' => self::SHORTAGE_REASON,
                ]));

                return;
            }
        }

        foreach ($reservations as $reservation) {
            $this->finish($reservation, $this->stock->consumeQuantity($reservation->storeId, $reservation->productId, $reservation->quantity));
        }
    }

    private function availableFor(StockReservationResponseDto $reservation): int
    {
        $locked = $this->stock->lockForUpdateByProductIds($reservation->storeId, [$reservation->productId]);

        return $locked === [] ? 0 : $locked[0]->available();
    }

    private function commit(StockReservationResponseDto $reservation): void
    {
        $this->finish($reservation, $this->stock->consumeReserved($reservation->storeId, $reservation->productId, $reservation->quantity));
    }

    private function finish(StockReservationResponseDto $reservation, ?StockResponseDto $stock): void
    {
        if ($stock === null) {
            return;
        }

        $this->stock->markReservationStatus($reservation->id, ReservationStatus::Committed);
        $this->outbox->record(OutboxEventDto::stockChanged($stock));
        $this->transactionManager->afterCommit(fn () => $this->cache->products($reservation->storeId)->flush());
    }
}
