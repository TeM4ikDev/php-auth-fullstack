<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ProductChangedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Indexing\SaveProductService;

final class IndexProduct
{
    public function __construct(
        private readonly SaveProductService $saveProduct,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(ProductChangedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if ($this->processedEvents->markProcessedIfNew($event->eventId, $event->type)) {
                $this->saveProduct->execute($event->product);
            }
        });
    }
}
