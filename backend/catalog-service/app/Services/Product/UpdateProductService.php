<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class UpdateProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactionManager,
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

            OutboxEvent::record('product.updated', [
                'id' => $product->id,
                'storeId' => $product->storeId,
                'categoryId' => $product->categoryId,
                'sku' => $product->sku,
                'slug' => $product->slug,
                'name' => $product->name,
                'priceMinor' => $product->priceMinor,
                'currency' => $product->currency,
                'status' => $product->status,
                'attributes' => $product->attributes,
            ]);

            return $product;
        });

        Cache::tags(["store:{$storeId}:products"])->flush();

        return $product;
    }
}
