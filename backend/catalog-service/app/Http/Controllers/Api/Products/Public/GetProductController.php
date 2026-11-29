<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products\Public;

use App\Http\Requests\Product\PublicGetProductRequest;
use App\Http\Resources\Product\ProductResource;
use App\Services\Product\GetPublicProductService;
use Illuminate\Http\JsonResponse;

final class GetProductController
{
    public function __construct(private readonly GetPublicProductService $service) {}

    public function __invoke(PublicGetProductRequest $request, string $idOrSlug): JsonResponse
    {
        $product = $this->service->execute($request->storeId(), $idOrSlug);

        return (new ProductResource($product))->response();
    }
}
