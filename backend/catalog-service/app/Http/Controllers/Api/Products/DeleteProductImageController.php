<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\StoreScopedRequest;
use App\Services\Product\DeleteProductImageService;
use Illuminate\Http\JsonResponse;

final class DeleteProductImageController
{
    public function __construct(private readonly DeleteProductImageService $service) {}

    public function __invoke(StoreScopedRequest $request, int $id, int $imageId): JsonResponse
    {
        $this->service->execute($request->storeId(), $id, $imageId);

        return response()->json(status: 204);
    }
}
