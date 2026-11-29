<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products\Public;

use App\Http\Requests\Product\PublicListProductsRequest;
use App\Http\Resources\Product\ProductResource;
use App\Services\Product\ListPublicProductsService;
use Illuminate\Http\JsonResponse;

final class ListProductsController
{
    public function __construct(private readonly ListPublicProductsService $service) {}

    public function __invoke(PublicListProductsRequest $request): JsonResponse
    {
        $result = $this->service->execute($request->toDto());

        return ProductResource::collection($result->items)->additional(['total' => $result->total])->response();
    }
}
