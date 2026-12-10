<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Product\ProductAttributeDto;
use App\Dto\Product\ProductDocumentDto;
use App\Enums\EventType;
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
            if ($this->processedEvents->markProcessedIfNew($event->eventId, EventType::from($event->type))) {
                $this->saveProduct->execute(new ProductDocumentDto(
                    $event->productId,
                    $event->storeId,
                    $event->categoryId,
                    $event->name,
                    $event->slug,
                    $event->description,
                    $event->priceMinor,
                    $event->currency,
                    $event->status,
                    array_map(
                        static fn (array $attribute): ProductAttributeDto => new ProductAttributeDto($attribute['name'], $attribute['value']),
                        $event->attributes,
                    ),
                    $event->image,
                    $event->version,
                ));
            }
        });
    }
}
