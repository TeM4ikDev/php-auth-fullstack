<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\StoreScopedRequest;
use App\Http\Resources\Product\ProductImageResource;
use App\Services\Product\ListProductImagesService;
use Illuminate\Http\JsonResponse;

final class ListProductImagesController
{
    public function __construct(private readonly ListProductImagesService $service) {}

    public function __invoke(StoreScopedRequest $request, int $id): JsonResponse
    {
        $images = $this->service->execute($request->storeId(), $id);

        return ProductImageResource::collection($images)->additional(['total' => count($images)])->response();
    }
}
