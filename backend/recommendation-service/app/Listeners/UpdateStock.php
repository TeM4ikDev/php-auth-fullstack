<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Product\StockDto;
use App\Enums\EventType;
use App\Events\StockChangedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;

final class UpdateStock
{
    public function __construct(
        private readonly ProductDocumentRepositoryInterface $products,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(StockChangedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if ($this->processedEvents->markProcessedIfNew($event->eventId, EventType::StockChanged)) {
                $this->products->saveStock(new StockDto(
                    $event->productId,
                    $event->storeId,
                    $event->available,
                    $event->version,
                ));
            }
        });
    }
}
