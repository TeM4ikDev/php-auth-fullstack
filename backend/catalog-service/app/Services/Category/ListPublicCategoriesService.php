<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Services\Cache\CatalogCache;
use App\Services\Store\PublicStoreGuard;

final class ListPublicCategoriesService
{
    private const CACHE_TTL_SECONDS = 3600;

    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly CatalogCache $cache,
        private readonly PublicStoreGuard $stores,
    ) {}

    public function execute(int $storeId): array
    {
        $this->stores->assertVisible($storeId);

        return $this->cache->categories($storeId)->remember(
            "catalog:tree:{$storeId}",
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->categories->getTree($storeId),
        );
    }
}
