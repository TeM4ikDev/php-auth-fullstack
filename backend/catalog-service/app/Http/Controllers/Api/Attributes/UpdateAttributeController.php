<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Attributes;

use App\Http\Requests\Attribute\UpdateAttributeRequest;
use App\Http\Resources\Attribute\AttributeResource;
use App\Services\Attribute\UpdateAttributeService;
use Illuminate\Http\JsonResponse;

final class UpdateAttributeController
{
    public function __construct(private readonly UpdateAttributeService $service) {}

    public function __invoke(UpdateAttributeRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $attribute = $this->service->execute($storeId, $id, $request->toDto());

        return (new AttributeResource($attribute))->response();
    }
}
