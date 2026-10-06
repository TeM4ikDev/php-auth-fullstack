<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\Product\ProductResource;
use App\Services\Product\UpdateProductService;
use Illuminate\Http\JsonResponse;

final class UpdateProductController
{
    public function __construct(private readonly UpdateProductService $service)
    {
    }

    public function __invoke(UpdateProductRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $product = $this->service->execute($storeId, $id, $request->toDto());

        return (new ProductResource($product))->response();
    }
}
