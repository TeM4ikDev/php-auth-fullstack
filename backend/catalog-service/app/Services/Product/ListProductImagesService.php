<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductImageRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;

final class ListProductImagesService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductImageRepositoryInterface $images,
    ) {}

    public function execute(int $storeId, int $productId): array
    {
        if ($this->products->getById($storeId, $productId) === null) {
            throw new ProductNotFoundException;
        }

        return $this->images->getByProductId($productId);
    }
}
