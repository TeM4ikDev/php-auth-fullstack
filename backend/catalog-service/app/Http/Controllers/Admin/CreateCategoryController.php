<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\CreateCategory;
use App\Http\Requests\Admin\CreateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;

final class CreateCategoryController
{
    public function __construct(
        private readonly CreateCategory $createCategory,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(CreateCategoryRequest $request): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');

        $category = $this->createCategory->handle(
            $storeId,
            $request->parentId(),
            $request->validated('name'),
            $request->validated('slug'),
            (int) $request->input('position', 0),
        );

        $this->cache->invalidateCategories($storeId);

        return response()->json(['data' => CategoryResource::fromDto($category)], 201);
    }
}
