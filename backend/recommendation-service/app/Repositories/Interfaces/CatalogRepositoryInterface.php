<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Catalog\CategoryDto;
use App\Dto\Catalog\StoreDto;

interface CatalogRepositoryInterface
{
    public function saveCategory(CategoryDto $category): void;

    public function categoryPath(int $categoryId): array;

    public function saveStore(StoreDto $store): void;

    public function isStoreActive(int $storeId): bool;

    public function activeStoreIds(int $limit): array;
}
