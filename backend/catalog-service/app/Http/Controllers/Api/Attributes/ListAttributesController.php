<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Attributes;

use App\Http\Resources\Attribute\AttributeResource;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListAttributesController
{
    public function __construct(private readonly AttributeRepositoryInterface $attributes)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $attributes = $this->attributes->getList((int) $request->attributes->get('storeId'));

        return AttributeResource::collection($attributes)->additional(['total' => count($attributes)])->response();
    }
}
