<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\UpdateCategory;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;

final class UpdateCategoryController
{
    public function __construct(
        private readonly UpdateCategory $updateCategory,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(UpdateCategoryRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');

        $category = $this->updateCategory->handle(
            $storeId,
            $id,
            $request->validated('name'),
            $request->validated('slug'),
            $request->parentId(),
        );

        $this->cache->invalidateCategories($storeId);

        return response()->json(['data' => CategoryResource::fromDto($category)]);
    }
}
