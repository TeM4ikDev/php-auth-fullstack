<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products\Public;

use App\Http\Requests\Product\PublicGetProductRequest;
use App\Http\Resources\Product\ProductResource;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

final class GetProductController
{
    private const CACHE_TTL_SECONDS = 900;

    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function __invoke(PublicGetProductRequest $request, string $idOrSlug): JsonResponse
    {
        $storeId = $request->storeId();

        $product = Cache::tags(["store:{$storeId}:products"])->remember(
            "catalog:product:{$storeId}:{$idOrSlug}",
            self::CACHE_TTL_SECONDS,
            function () use ($storeId, $idOrSlug) {
                $product = $this->products->getByIdOrSlug($storeId, $idOrSlug);

                if ($product === null) {
                    abort(404, 'Product not found.');
                }

                return $product;
            },
        );

        return (new ProductResource($product))->response();
    }
}
