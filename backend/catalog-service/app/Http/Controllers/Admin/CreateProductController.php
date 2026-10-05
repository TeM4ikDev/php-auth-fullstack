<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\CreateProduct;
use App\Http\Requests\Admin\CreateProductRequest;
use App\Http\Resources\ProductResource;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;

final class CreateProductController
{
    public function __construct(
        private readonly CreateProduct $createProduct,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(CreateProductRequest $request): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');

        $product = $this->createProduct->handle(
            $storeId,
            (int) $request->validated('categoryId'),
            $request->validated('sku'),
            $request->validated('slug'),
            $request->validated('name'),
            $request->input('description'),
            (int) $request->validated('priceMinor'),
            $request->validated('currency'),
            $request->attributeValues(),
        );

        $this->cache->invalidateProducts($storeId);

        return response()->json(['data' => ProductResource::fromDto($product)], 201);
    }
}
