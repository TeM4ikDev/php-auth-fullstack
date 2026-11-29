<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Http\Requests\StoreScopedRequest;
use App\Http\Resources\Category\CategoryAttributeResource;
use App\Services\Category\ListCategoryAttributesService;
use Illuminate\Http\JsonResponse;

final class ListCategoryAttributesController
{
    public function __construct(private readonly ListCategoryAttributesService $service) {}

    public function __invoke(StoreScopedRequest $request, int $id): JsonResponse
    {
        $attributes = $this->service->execute($request->storeId(), $id);

        return CategoryAttributeResource::collection($attributes)->additional(['total' => count($attributes)])->response();
    }
}
