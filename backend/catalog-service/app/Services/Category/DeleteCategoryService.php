<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Exceptions\CategoryHasProductsException;
use App\Exceptions\CategoryNotFoundException;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class DeleteCategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(int $storeId, int $categoryId): void
    {
        if ($this->categories->getById($storeId, $categoryId) === null) {
            throw new CategoryNotFoundException;
        }

        if ($this->categories->hasProducts($categoryId)) {
            throw new CategoryHasProductsException;
        }

        $this->categories->delete($storeId, $categoryId);

        $this->cache->categories($storeId)->flush();
    }
}
