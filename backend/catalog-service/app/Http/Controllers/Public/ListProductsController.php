<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Application\Service\ListProducts;
use App\Http\Requests\Public\ListProductsRequest;
use App\Http\Resources\CollectionResource;
use App\Http\Resources\ProductResource;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;

final class ListProductsController
{
    public function __construct(
        private readonly ListProducts $listProducts,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(ListProductsRequest $request): JsonResponse
    {
        $filter = $request->toFilter();
        $cacheKey = md5(serialize($filter));

        $result = $this->cache->rememberProductListing($filter->storeId, $cacheKey, fn () => $this->listProducts->handle($filter));

        return response()->json(CollectionResource::wrap(
            array_map(ProductResource::fromDto(...), $result->items),
            $result->total,
        ));
    }
}
