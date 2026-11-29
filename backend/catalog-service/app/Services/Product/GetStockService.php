<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Stock\StockResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;

final class GetStockService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly ProductRepositoryInterface $products,
    ) {}

    public function execute(int $storeId, int $productId): StockResponseDto
    {
        $stock = $this->stock->getByProductId($storeId, $productId);

        if ($stock !== null) {
            return $stock;
        }

        if ($this->products->getById($storeId, $productId) === null) {
            throw new ProductNotFoundException;
        }

        return new StockResponseDto($productId, $storeId, 0, 0);
    }
}
