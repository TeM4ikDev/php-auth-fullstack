<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products\Public;

use App\Http\Requests\Product\PublicListProductsRequest;
use App\Http\Resources\Product\ProductResource;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

final class ListProductsController
{
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function __invoke(PublicListProductsRequest $request): JsonResponse
    {
        $filter = $request->toFilter();
        $cacheKey = 'catalog:products:' . $filter->storeId . ':' . md5(serialize($filter));

        $result = Cache::tags(["store:{$filter->storeId}:products"])->remember(
            $cacheKey,
            self::CACHE_TTL_SECONDS,
            fn () => $this->products->getList($filter),
        );

        return ProductResource::collection($result->items)->additional(['total' => $result->total])->response();
    }
}
