<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductFacetsFilterDto;
use App\Repositories\Interfaces\ProductFacetRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class ListProductFacetsService
{
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(private readonly ProductFacetRepositoryInterface $facets) {}

    public function execute(ProductFacetsFilterDto $filter): array
    {
        return Cache::tags(["store:{$filter->storeId}:products"])->remember(
            "catalog:facets:{$filter->storeId}:".md5(serialize($filter)),
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->facets->getList($filter),
        );
    }
}
