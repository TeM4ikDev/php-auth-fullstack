<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Resources\Stock\StockResource;
use App\Services\Product\GetStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetStockController
{
    public function __construct(private readonly GetStockService $service) {}

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $stock = $this->service->execute((int) $request->attributes->get('storeId'), $id);

        return (new StockResource($stock))->response();
    }
}
