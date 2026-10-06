<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Http\Resources\Category\CategoryResource;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListCategoriesController
{
    public function __construct(private readonly CategoryRepositoryInterface $categories)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $tree = $this->categories->getTree((int) $request->attributes->get('storeId'));

        return CategoryResource::collection($tree)->response();
    }
}
