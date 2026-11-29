<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductFacetsFilterDto;
use App\Repositories\Interfaces\ProductFacetRepositoryInterface;
use App\Services\Cache\CatalogCache;
use App\Services\Store\PublicStoreGuard;

final class ListProductFacetsService
{
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly ProductFacetRepositoryInterface $facets,
        private readonly CatalogCache $cache,
        private readonly PublicStoreGuard $stores,
    ) {}

    public function execute(ProductFacetsFilterDto $filter): array
    {
        $this->stores->assertVisible($filter->storeId);

        return $this->cache->products($filter->storeId)->remember(
            "catalog:facets:{$filter->storeId}:".md5(serialize($filter)),
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->facets->getList($filter),
        );
    }
}
