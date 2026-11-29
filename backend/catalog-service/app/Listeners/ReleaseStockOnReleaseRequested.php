<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\EventType;
use App\Events\StockReleaseRequestedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Stock\ReleaseStockService;

final class ReleaseStockOnReleaseRequested
{
    public function __construct(
        private readonly ReleaseStockService $releaseStock,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(StockReleaseRequestedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if (! $this->processedEvents->markProcessedIfNew($event->eventId, EventType::StockReleaseRequested)) {
                return;
            }

            $this->releaseStock->execute($event->orderId);
        });
    }
}
