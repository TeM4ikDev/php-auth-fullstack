<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Http\Requests\StoreScopedRequest;
use App\Http\Resources\Product\ProductFacetResource;
use App\Services\Category\ListCategoryAttributeValuesService;
use Illuminate\Http\JsonResponse;

final class ListCategoryAttributeValuesController
{
    public function __construct(private readonly ListCategoryAttributeValuesService $service) {}

    public function __invoke(StoreScopedRequest $request, int $id): JsonResponse
    {
        return ProductFacetResource::collection($this->service->execute($request->storeId(), $id))->response();
    }
}
