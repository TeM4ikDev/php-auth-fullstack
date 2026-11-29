<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\StoreScopedRequest;
use App\Http\Resources\Product\ProductResource;
use App\Services\Product\GetProductService;
use Illuminate\Http\JsonResponse;

final class GetProductController
{
    public function __construct(private readonly GetProductService $service) {}

    public function __invoke(StoreScopedRequest $request, int $id): JsonResponse
    {
        $product = $this->service->execute($request->storeId(), $id);

        return (new ProductResource($product))->response();
    }
}
