<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class UpdateProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
    ) {
    }

    public function execute(int $storeId, int $productId, ProductDto $dto): ProductResponseDto
    {
        if ($this->products->getById($storeId, $productId) === null) {
            throw new ProductNotFoundException;
        }

        $product = $this->transactionManager->transaction(function () use ($storeId, $productId, $dto): ProductResponseDto {
            $product = $this->products->update($storeId, $productId, $dto)
                ?? throw new ProductNotFoundException;

            $this->outbox->record(OutboxEventDto::productUpdated($product));

            return $product;
        });

        Cache::tags(["store:{$storeId}:products"])->flush();

        return $product;
    }
}
