<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\CategoryChangedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Indexing\SaveCategoryService;

final class SaveCategory
{
    public function __construct(
        private readonly SaveCategoryService $saveCategory,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(CategoryChangedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if ($this->processedEvents->markProcessedIfNew($event->eventId, $event->type)) {
                $this->saveCategory->execute($event->category);
            }
        });
    }
}
