<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Services\Category\DeleteCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteCategoryController
{
    public function __construct(private readonly DeleteCategoryService $service)
    {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $this->service->execute($storeId, $id);

        return response()->json(null, 204);
    }
}
