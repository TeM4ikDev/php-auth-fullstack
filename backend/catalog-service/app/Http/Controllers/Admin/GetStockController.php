<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\GetStock;
use App\Http\Resources\StockResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetStockController
{
    public function __construct(private readonly GetStock $getStock)
    {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $stock = $this->getStock->handle((int) $request->attributes->get('storeId'), $id);

        return response()->json(['data' => StockResource::fromDto($stock)]);
    }
}
