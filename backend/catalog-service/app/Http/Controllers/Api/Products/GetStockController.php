<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\StoreScopedRequest;
use App\Http\Resources\Stock\StockResource;
use App\Services\Product\GetStockService;
use Illuminate\Http\JsonResponse;

final class GetStockController
{
    public function __construct(private readonly GetStockService $service) {}

    public function __invoke(StoreScopedRequest $request, int $id): JsonResponse
    {
        $stock = $this->service->execute($request->storeId(), $id);

        return (new StockResource($stock))->response();
    }
}
