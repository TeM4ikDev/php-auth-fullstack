<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\EventType;
use App\Events\OrderPaidEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Stock\CommitStockService;

final class CommitStockOnOrderPaid
{
    public function __construct(
        private readonly CommitStockService $commitStock,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(OrderPaidEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if (! $this->processedEvents->markProcessedIfNew($event->eventId, EventType::OrderPaid)) {
                return;
            }

            $this->commitStock->execute($event->orderId);
        });
    }
}
