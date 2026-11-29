<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductRepositoryInterface;

final class GetProductService
{
    public function __construct(private readonly ProductRepositoryInterface $products) {}

    public function execute(int $storeId, int $productId): ProductResponseDto
    {
        return $this->products->getById($storeId, $productId)
            ?? throw new ProductNotFoundException;
    }
}
