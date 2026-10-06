<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories\Public;

use App\Http\Requests\Category\ListCategoriesRequest;
use App\Http\Resources\Category\CategoryResource;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

final class ListCategoriesController
{
    private const CACHE_TTL_SECONDS = 3600;

    public function __construct(private readonly CategoryRepositoryInterface $categories)
    {
    }

    public function __invoke(ListCategoriesRequest $request): JsonResponse
    {
        $storeId = $request->storeId();

        $tree = Cache::tags(["store:{$storeId}:categories"])->remember(
            "catalog:tree:{$storeId}",
            self::CACHE_TTL_SECONDS,
            fn () => $this->categories->getTree($storeId),
        );

        return CategoryResource::collection($tree)->response();
    }
}
