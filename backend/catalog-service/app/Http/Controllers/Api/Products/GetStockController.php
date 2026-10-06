<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Dto\Stock\StockResponseDto;
use App\Http\Resources\Stock\StockResource;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetStockController
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly ProductRepositoryInterface $products,
    ) {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');

        $stock = $this->stock->getByProductId($storeId, $id);

        if ($stock === null) {
            if ($this->products->getById($storeId, $id) === null) {
                abort(404, 'Product not found.');
            }

            $stock = new StockResponseDto($id, $storeId, 0, 0);
        }

        return (new StockResource($stock))->response();
    }
}
