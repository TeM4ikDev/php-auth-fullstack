<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\ListAttributes;
use App\Http\Resources\AttributeResource;
use App\Http\Resources\CollectionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListAttributesController
{
    public function __construct(private readonly ListAttributes $listAttributes)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $attributes = $this->listAttributes->handle((int) $request->attributes->get('storeId'));

        return response()->json(CollectionResource::wrap(
            array_map(AttributeResource::fromDto(...), $attributes),
            count($attributes),
        ));
    }
}
