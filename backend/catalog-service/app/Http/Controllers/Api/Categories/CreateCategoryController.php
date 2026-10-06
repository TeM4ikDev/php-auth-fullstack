<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Http\Requests\Category\CreateCategoryRequest;
use App\Http\Resources\Category\CategoryResource;
use App\Services\Category\CreateCategoryService;
use Illuminate\Http\JsonResponse;

final class CreateCategoryController
{
    public function __construct(private readonly CreateCategoryService $service)
    {
    }

    public function __invoke(CreateCategoryRequest $request): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $category = $this->service->execute($storeId, $request->toDto());

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }
}
