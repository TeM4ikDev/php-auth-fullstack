<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Attributes;

use App\Http\Requests\Attribute\UpdateAttributeRequest;
use App\Http\Resources\Attribute\AttributeResource;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use Illuminate\Http\JsonResponse;

final class UpdateAttributeController
{
    public function __construct(private readonly AttributeRepositoryInterface $attributes)
    {
    }

    public function __invoke(UpdateAttributeRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $attribute = $this->attributes->update($storeId, $id, $request->toDto());

        return (new AttributeResource($attribute))->response();
    }
}
