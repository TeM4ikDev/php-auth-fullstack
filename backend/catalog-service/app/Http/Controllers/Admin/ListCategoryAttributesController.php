<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\ListCategoryAttributes;
use App\Http\Resources\CategoryAttributeResource;
use App\Http\Resources\CollectionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListCategoryAttributesController
{
    public function __construct(private readonly ListCategoryAttributes $listCategoryAttributes)
    {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $attributes = $this->listCategoryAttributes->handle((int) $request->attributes->get('storeId'), $id);

        return response()->json(CollectionResource::wrap(
            array_map(CategoryAttributeResource::fromDto(...), $attributes),
            count($attributes),
        ));
    }
}
