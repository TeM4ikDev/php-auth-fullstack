<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\AssignAttributeToCategory;
use App\Http\Requests\Admin\AssignAttributeRequest;
use Illuminate\Http\JsonResponse;

final class AssignAttributeController
{
    public function __construct(private readonly AssignAttributeToCategory $assignAttribute)
    {
    }

    public function __invoke(AssignAttributeRequest $request, int $id): JsonResponse
    {
        $this->assignAttribute->handle(
            (int) $request->attributes->get('storeId'),
            $id,
            (int) $request->validated('attributeId'),
            $request->boolean('isRequired'),
            (int) $request->input('position', 0),
        );

        return response()->json(null, 204);
    }
}
