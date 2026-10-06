<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Http\Requests\Category\AssignAttributeRequest;
use App\Services\Category\AssignAttributeToCategoryService;
use Illuminate\Http\JsonResponse;

final class AssignAttributeController
{
    public function __construct(private readonly AssignAttributeToCategoryService $service)
    {
    }

    public function __invoke(AssignAttributeRequest $request, int $id): JsonResponse
    {
        $this->service->execute(
            (int) $request->attributes->get('storeId'),
            $id,
            (int) $request->validated('attributeId'),
            $request->boolean('isRequired'),
            (int) $request->input('position', 0),
        );

        return response()->json(null, 204);
    }
}
