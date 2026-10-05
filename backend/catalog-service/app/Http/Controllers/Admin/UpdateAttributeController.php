<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\UpdateAttribute;
use App\Http\Requests\Admin\UpdateAttributeRequest;
use App\Http\Resources\AttributeResource;
use Illuminate\Http\JsonResponse;

final class UpdateAttributeController
{
    public function __construct(private readonly UpdateAttribute $updateAttribute)
    {
    }

    public function __invoke(UpdateAttributeRequest $request, int $id): JsonResponse
    {
        $attribute = $this->updateAttribute->handle(
            (int) $request->attributes->get('storeId'),
            $id,
            $request->validated('name'),
        );

        return response()->json(['data' => AttributeResource::fromDto($attribute)]);
    }
}
