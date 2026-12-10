<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Catalog\StoreDto;
use App\Enums\EventType;
use App\Events\StoreChangedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CatalogRepositoryInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;

final class SaveStore
{
    public function __construct(
        private readonly CatalogRepositoryInterface $catalog,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(StoreChangedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if ($this->processedEvents->markProcessedIfNew($event->eventId, EventType::StoreUpdated)) {
                $this->catalog->saveStore(new StoreDto($event->storeId, $event->status, $event->version));
            }
        });
    }
}
