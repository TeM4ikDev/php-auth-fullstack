<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\PaginatedResponseDto;
use App\Dto\Product\ProductFiltersDto;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;
use App\Services\Store\PublicStoreGuard;

final class ListPublicProductsService
{
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CatalogCache $cache,
        private readonly PublicStoreGuard $stores,
    ) {}

    public function execute(ProductFiltersDto $filter): PaginatedResponseDto
    {
        $this->stores->assertVisible($filter->storeId);

        return $this->cache->products($filter->storeId)->remember(
            "catalog:products:{$filter->storeId}:".md5(serialize($filter)),
            self::CACHE_TTL_SECONDS,
            fn (): PaginatedResponseDto => $this->products->getList($filter),
        );
    }
}
