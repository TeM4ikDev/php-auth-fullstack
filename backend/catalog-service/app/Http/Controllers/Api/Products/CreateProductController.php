<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\Product\CreateProductRequest;
use App\Http\Resources\Product\ProductResource;
use App\Services\Product\CreateProductService;
use Illuminate\Http\JsonResponse;

final class CreateProductController
{
    public function __construct(private readonly CreateProductService $service)
    {
    }

    public function __invoke(CreateProductRequest $request): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $product = $this->service->execute($storeId, $request->toDto());

        return (new ProductResource($product))->response()->setStatusCode(201);
    }
}
