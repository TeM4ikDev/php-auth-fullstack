<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\DeleteCategory;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteCategoryController
{
    public function __construct(
        private readonly DeleteCategory $deleteCategory,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');

        $this->deleteCategory->handle($storeId, $id);

        $this->cache->invalidateCategories($storeId);

        return response()->json(null, 204);
    }
}
