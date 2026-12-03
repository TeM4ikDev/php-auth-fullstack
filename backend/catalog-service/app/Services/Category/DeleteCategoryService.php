<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Dto\Category\CategorySubtreeNodeDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Exceptions\CategoryHasProductsException;
use App\Exceptions\CategoryNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class DeleteCategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly CatalogCache $cache,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
    ) {}

    public function execute(int $storeId, int $categoryId): void
    {
        if ($this->categories->getById($storeId, $categoryId) === null) {
            throw new CategoryNotFoundException;
        }

        if ($this->categories->hasProducts($categoryId)) {
            throw new CategoryHasProductsException;
        }

        $this->transactionManager->transaction(function () use ($storeId, $categoryId): void {
            $subtree = $this->categories->getSubtreeRelativeDepths($categoryId);
            $this->categories->delete($storeId, $categoryId);

            foreach (array_map(static fn (CategorySubtreeNodeDto $node): int => $node->descendantId, $subtree) as $removedId) {
                $this->outbox->record(OutboxEventDto::categoryDeleted($storeId, $removedId));
            }
        });

        $this->cache->categories($storeId)->flush();
    }
}
