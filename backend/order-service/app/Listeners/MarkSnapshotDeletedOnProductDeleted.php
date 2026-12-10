<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\EventType;
use App\Events\ProductDeletedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Repositories\Interfaces\ProductSnapshotRepositoryInterface;
use DateTimeImmutable;

final class MarkSnapshotDeletedOnProductDeleted
{
    public function __construct(
        private readonly ProductSnapshotRepositoryInterface $products,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(ProductDeletedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if (! $this->processedEvents->markProcessedIfNew($event->eventId, EventType::ProductDeleted)) {
                return;
            }

            $this->products->markDeleted($event->productId, new DateTimeImmutable($event->occurredAt));
        });
    }
}
