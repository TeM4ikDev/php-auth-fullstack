<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Http\Requests\StoreScopedRequest;
use App\Http\Resources\Category\CategoryResource;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use Illuminate\Http\JsonResponse;

final class ListCategoriesController
{
    public function __construct(private readonly CategoryRepositoryInterface $categories) {}

    public function __invoke(StoreScopedRequest $request): JsonResponse
    {
        return CategoryResource::collection($this->categories->getTree($request->storeId()))->response();
    }
}
