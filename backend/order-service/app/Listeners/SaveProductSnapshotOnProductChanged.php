<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Product\ProductSnapshotDto;
use App\Enums\EventType;
use App\Events\ProductChangedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Product\SaveProductSnapshotService;
use DateTimeImmutable;

final class SaveProductSnapshotOnProductChanged
{
    public function __construct(
        private readonly SaveProductSnapshotService $saveSnapshot,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(ProductChangedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if (! $this->processedEvents->markProcessedIfNew($event->eventId, EventType::ProductUpdated)) {
                return;
            }

            $this->saveSnapshot->execute(new ProductSnapshotDto(
                $event->productId,
                $event->storeId,
                $event->name,
                $event->priceMinor,
                $event->currency,
                $event->status,
                new DateTimeImmutable($event->occurredAt),
            ));
        });
    }
}
