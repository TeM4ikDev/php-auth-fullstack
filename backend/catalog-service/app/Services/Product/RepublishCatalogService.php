<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Outbox\RepublishResultDto;
use App\Dto\Product\ProductResponseDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use App\Repositories\Interfaces\StoreRepositoryInterface;

final class RepublishCatalogService
{
    private const BATCH_SIZE = 200;

    public function __construct(
        private readonly StoreRepositoryInterface $stores,
        private readonly CategoryRepositoryInterface $categories,
        private readonly ProductRepositoryInterface $products,
        private readonly StockRepositoryInterface $stock,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function execute(): RepublishResultDto
    {
        return new RepublishResultDto($this->republishStores(), $this->republishCategories(), $this->republishProducts());
    }

    private function republishStores(): int
    {
        $stores = $this->stores->getList();

        $this->transactionManager->transaction(function () use ($stores): void {
            foreach ($stores as $store) {
                $this->outbox->record(OutboxEventDto::storeUpdated($store));
            }
        });

        return count($stores);
    }

    private function republishCategories(): int
    {
        $categories = $this->categories->getAll();

        $this->transactionManager->transaction(function () use ($categories): void {
            foreach ($categories as $category) {
                $this->outbox->record(OutboxEventDto::categoryUpdated($category));
            }
        });

        return count($categories);
    }

    private function republishProducts(): int
    {
        $total = 0;
        $afterId = 0;

        while (($batch = $this->products->getBatchAfterId($afterId, self::BATCH_SIZE)) !== []) {
            $this->republishBatch($batch);
            $total += count($batch);
            $afterId = $batch[array_key_last($batch)]->id;
        }

        return $total;
    }

    private function republishBatch(array $products): void
    {
        $ids = array_map(static fn (ProductResponseDto $product): int => $product->id, $products);

        $this->transactionManager->transaction(function () use ($products, $ids): void {
            foreach ($products as $product) {
                $this->outbox->record(OutboxEventDto::productUpdated($product));
            }

            foreach ($this->stock->getByProductIds($ids) as $stock) {
                $this->outbox->record(OutboxEventDto::stockChanged($stock));
            }
        });
    }
}
