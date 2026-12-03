<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\AdminPriceHistoryRequestDto;
use App\Dto\Product\PriceHistoryResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductRepositoryInterface;

final class GetAdminPriceHistoryService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly PriceHistoryBuilder $builder,
    ) {}

    public function execute(AdminPriceHistoryRequestDto $data): PriceHistoryResponseDto
    {
        $product = $this->products->getById($data->storeId, $data->productId)
            ?? throw new ProductNotFoundException;

        return $this->builder->build($product, $data->days);
    }
}
