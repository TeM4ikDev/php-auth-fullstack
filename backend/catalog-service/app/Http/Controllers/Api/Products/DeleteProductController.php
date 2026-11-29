<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\StoreScopedRequest;
use App\Services\Product\DeleteProductService;
use Illuminate\Http\JsonResponse;

final class DeleteProductController
{
    public function __construct(private readonly DeleteProductService $service) {}

    public function __invoke(StoreScopedRequest $request, int $id): JsonResponse
    {
        $this->service->execute($request->storeId(), $id);

        return response()->json(status: 204);
    }
}
