<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\EventType;
use App\Events\StockReservationFailedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Saga\RejectReservationService;

final class CancelOrderOnReservationFailed
{
    public function __construct(
        private readonly RejectReservationService $rejectReservation,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(StockReservationFailedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if (! $this->processedEvents->markProcessedIfNew($event->eventId, EventType::StockReservationFailed)) {
                return;
            }

            $this->rejectReservation->execute($event->orderId);
        });
    }
}
