<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\GetCategoryTree;
use App\Http\Resources\CategoryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListCategoriesController
{
    public function __construct(private readonly GetCategoryTree $getCategoryTree)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $tree = $this->getCategoryTree->handle((int) $request->attributes->get('storeId'));

        return response()->json(['data' => array_map(CategoryResource::fromDto(...), $tree)]);
    }
}
