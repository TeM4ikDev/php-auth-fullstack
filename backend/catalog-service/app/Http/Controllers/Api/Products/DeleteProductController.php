<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Services\Product\DeleteProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteProductController
{
    public function __construct(private readonly DeleteProductService $service)
    {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $this->service->execute($storeId, $id);

        return response()->json(null, 204);
    }
}
