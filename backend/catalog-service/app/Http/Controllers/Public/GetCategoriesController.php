<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Application\Service\GetCategoryTree;
use App\Http\Requests\Public\ListCategoriesRequest;
use App\Http\Resources\CategoryResource;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;

final class GetCategoriesController
{
    public function __construct(
        private readonly GetCategoryTree $getCategoryTree,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(ListCategoriesRequest $request): JsonResponse
    {
        $storeId = $request->storeId();

        $tree = $this->cache->rememberTree($storeId, fn () => $this->getCategoryTree->handle($storeId));

        return response()->json(['data' => array_map(CategoryResource::fromDto(...), $tree)]);
    }
}
