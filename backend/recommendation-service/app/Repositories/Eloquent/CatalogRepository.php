<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Catalog\CategoryDto;
use App\Dto\Catalog\StoreDto;
use App\Enums\CatalogStatus;
use App\Models\Category;
use App\Models\Store;
use App\Repositories\Interfaces\CatalogRepositoryInterface;

final class CatalogRepository implements CatalogRepositoryInterface
{
    private const MAX_DEPTH = 10;

    public function saveCategory(CategoryDto $category): void
    {
        $current = Category::query()->whereKey($category->categoryId)->lockForUpdate()->first();

        if ($current !== null && ($current->deleted || $current->version >= $category->version)) {
            return;
        }

        Category::query()->updateOrCreate(['category_id' => $category->categoryId], [
            'store_id' => $category->storeId,
            'parent_id' => $category->parentId,
            'name' => $category->name,
            'deleted' => $category->deleted,
            'version' => $category->version,
        ]);
    }

    public function categoryPath(int $categoryId): array
    {
        $names = [];
        $next = $categoryId;

        while ($next !== null && count($names) < self::MAX_DEPTH) {
            $category = Category::query()->whereKey($next)->where('deleted', false)->first();

            if ($category === null) {
                break;
            }

            array_unshift($names, $category->name);
            $next = $category->parent_id;
        }

        return $names;
    }

    public function saveStore(StoreDto $store): void
    {
        $current = Store::query()->whereKey($store->storeId)->lockForUpdate()->first();

        if ($current !== null && $current->version >= $store->version) {
            return;
        }

        Store::query()->updateOrCreate(
            ['store_id' => $store->storeId],
            ['status' => $store->status, 'version' => $store->version],
        );
    }

    public function isStoreActive(int $storeId): bool
    {
        return Store::query()->whereKey($storeId)->where('status', CatalogStatus::Active->value)->exists();
    }

    public function activeStoreIds(int $limit): array
    {
        return Store::query()
            ->where('status', CatalogStatus::Active->value)
            ->orderBy('store_id')
            ->limit($limit)
            ->pluck('store_id')
            ->all();
    }
}
