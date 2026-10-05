<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\UpdateProduct;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;

final class UpdateProductController
{
    public function __construct(
        private readonly UpdateProduct $updateProduct,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(UpdateProductRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');

        $product = $this->updateProduct->handle(
            $storeId,
            $id,
            $request->validated('name'),
            $request->input('description'),
            (int) $request->validated('priceMinor'),
            $request->validated('status'),
            $request->attributeValues(),
        );

        $this->cache->invalidateProducts($storeId);

        return response()->json(['data' => ProductResource::fromDto($product)]);
    }
}
