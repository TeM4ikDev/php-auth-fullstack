<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Store\StoreSnapshotDto;
use App\Enums\EventType;
use App\Events\StoreChangedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Repositories\Interfaces\StoreSnapshotRepositoryInterface;
use DateTimeImmutable;

final class SaveStoreSnapshotOnStoreChanged
{
    public function __construct(
        private readonly StoreSnapshotRepositoryInterface $stores,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(StoreChangedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if (! $this->processedEvents->markProcessedIfNew($event->eventId, EventType::StoreUpdated)) {
                return;
            }

            $this->stores->saveIfNewer(new StoreSnapshotDto(
                $event->storeId,
                $event->status,
                new DateTimeImmutable($event->occurredAt),
            ));
        });
    }
}
