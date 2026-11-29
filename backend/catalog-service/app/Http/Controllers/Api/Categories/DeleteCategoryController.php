<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories;

use App\Http\Requests\StoreScopedRequest;
use App\Services\Category\DeleteCategoryService;
use Illuminate\Http\JsonResponse;

final class DeleteCategoryController
{
    public function __construct(private readonly DeleteCategoryService $service) {}

    public function __invoke(StoreScopedRequest $request, int $id): JsonResponse
    {
        $this->service->execute($request->storeId(), $id);

        return response()->json(status: 204);
    }
}
