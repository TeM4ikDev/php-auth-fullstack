<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Services\Product\DeleteProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteProductImageController
{
    public function __construct(private readonly DeleteProductImageService $service)
    {
    }

    public function __invoke(Request $request, int $id, int $imageId): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $this->service->execute($storeId, $id, $imageId);

        return response()->json(null, 204);
    }
}
