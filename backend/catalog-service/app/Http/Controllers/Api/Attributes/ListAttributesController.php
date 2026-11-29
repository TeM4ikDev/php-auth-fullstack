<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Attributes;

use App\Http\Requests\StoreScopedRequest;
use App\Http\Resources\Attribute\AttributeResource;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use Illuminate\Http\JsonResponse;

final class ListAttributesController
{
    public function __construct(private readonly AttributeRepositoryInterface $attributes) {}

    public function __invoke(StoreScopedRequest $request): JsonResponse
    {
        $attributes = $this->attributes->getList($request->storeId());

        return AttributeResource::collection($attributes)->additional(['total' => count($attributes)])->response();
    }
}
