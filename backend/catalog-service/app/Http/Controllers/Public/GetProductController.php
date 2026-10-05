<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Application\Service\GetProduct;
use App\Http\Requests\Public\GetProductRequest;
use App\Http\Resources\ProductResource;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;

final class GetProductController
{
    public function __construct(
        private readonly GetProduct $getProduct,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(GetProductRequest $request, string $idOrSlug): JsonResponse
    {
        $storeId = $request->storeId();

        $product = $this->cache->rememberProduct($storeId, $idOrSlug, fn () => $this->getProduct->handle($storeId, $idOrSlug));

        return response()->json(['data' => ProductResource::fromDto($product)]);
    }
}
