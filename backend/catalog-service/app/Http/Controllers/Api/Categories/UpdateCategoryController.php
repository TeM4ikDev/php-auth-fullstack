<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\Category\CategoryResource;
use App\Services\Category\UpdateCategoryService;
use Illuminate\Http\JsonResponse;

final class UpdateCategoryController
{
    public function __construct(private readonly UpdateCategoryService $service)
    {
    }

    public function __invoke(UpdateCategoryRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $category = $this->service->execute($storeId, $id, $request->toDto());

        return (new CategoryResource($category))->response();
    }
}
