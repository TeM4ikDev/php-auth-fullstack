<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Attributes;

use App\Http\Requests\Attribute\CreateAttributeRequest;
use App\Http\Resources\Attribute\AttributeResource;
use App\Services\Attribute\CreateAttributeService;
use Illuminate\Http\JsonResponse;

final class CreateAttributeController
{
    public function __construct(private readonly CreateAttributeService $service) {}

    public function __invoke(CreateAttributeRequest $request): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $attribute = $this->service->execute($storeId, $request->toDto());

        return (new AttributeResource($attribute))->response()->setStatusCode(201);
    }
}
