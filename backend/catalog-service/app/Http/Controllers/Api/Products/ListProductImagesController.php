<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Resources\Product\ProductImageResource;
use App\Services\Product\ListProductImagesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListProductImagesController
{
    public function __construct(private readonly ListProductImagesService $service) {}

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $images = $this->service->execute((int) $request->attributes->get('storeId'), $id);

        return ProductImageResource::collection($images)->additional(['total' => count($images)])->response();
    }
}
