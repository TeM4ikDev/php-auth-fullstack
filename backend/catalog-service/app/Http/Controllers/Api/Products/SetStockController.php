<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\Product\SetStockRequest;
use App\Http\Resources\Stock\StockResource;
use App\Services\Stock\SetStockService;
use Illuminate\Http\JsonResponse;

final class SetStockController
{
    public function __construct(private readonly SetStockService $service)
    {
    }

    public function __invoke(SetStockRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $stock = $this->service->execute($storeId, $id, (int) $request->validated('quantity'));

        return (new StockResource($stock))->response();
    }
}
