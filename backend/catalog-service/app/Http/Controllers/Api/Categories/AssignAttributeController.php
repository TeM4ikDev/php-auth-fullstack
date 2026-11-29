<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Http\Requests\Category\AssignAttributeRequest;
use App\Services\Category\AssignAttributeToCategoryService;
use Illuminate\Http\JsonResponse;

final class AssignAttributeController
{
    public function __construct(private readonly AssignAttributeToCategoryService $service) {}

    public function __invoke(AssignAttributeRequest $request): JsonResponse
    {
        $this->service->execute($request->toDto());

        return response()->json(status: 204);
    }
}
