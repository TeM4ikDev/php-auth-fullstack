<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\EventType;
use App\Events\StockCommitFailedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Saga\CancelUnfulfillableOrderService;

final class CancelOrderOnCommitFailed
{
    public function __construct(
        private readonly CancelUnfulfillableOrderService $cancel,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(StockCommitFailedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if (! $this->processedEvents->markProcessedIfNew($event->eventId, EventType::StockCommitFailed)) {
                return;
            }

            $this->cancel->execute($event->orderId);
        });
    }
}
