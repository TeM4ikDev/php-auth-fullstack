<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Catalog\CategoryDto;
use App\Enums\EventType;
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
            if ($this->processedEvents->markProcessedIfNew($event->eventId, EventType::from($event->type))) {
                $this->saveCategory->execute(new CategoryDto(
                    $event->categoryId,
                    $event->storeId,
                    $event->parentId,
                    $event->name,
                    $event->deleted,
                    $event->version,
                ));
            }
        });
    }
}
