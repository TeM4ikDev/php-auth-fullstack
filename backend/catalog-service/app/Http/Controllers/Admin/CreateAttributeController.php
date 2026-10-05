<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\CreateAttribute;
use App\Http\Requests\Admin\CreateAttributeRequest;
use App\Http\Resources\AttributeResource;
use Illuminate\Http\JsonResponse;

final class CreateAttributeController
{
    public function __construct(private readonly CreateAttribute $createAttribute)
    {
    }

    public function __invoke(CreateAttributeRequest $request): JsonResponse
    {
        $attribute = $this->createAttribute->handle(
            (int) $request->attributes->get('storeId'),
            $request->validated('code'),
            $request->validated('name'),
            $request->validated('type'),
            $request->options(),
        );

        return response()->json(['data' => AttributeResource::fromDto($attribute)], 201);
    }
}
