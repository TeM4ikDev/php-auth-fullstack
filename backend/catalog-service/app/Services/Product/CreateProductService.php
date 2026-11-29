<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductResponseDto;
use App\Exceptions\CategoryNotFoundException;
use App\Exceptions\ProductSlugTakenException;
use App\Exceptions\SkuTakenException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class CreateProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CategoryRepositoryInterface $categories,
        private readonly TransactionManagerInterface $transactionManager,
    ) {
    }

    public function execute(int $storeId, ProductDto $dto): ProductResponseDto
    {
        if ($this->categories->getById($storeId, (int) $dto->categoryId) === null) {
            throw new CategoryNotFoundException;
        }

        if ($this->products->existsSku($storeId, (string) $dto->sku)) {
            throw new SkuTakenException((string) $dto->sku);
        }

        if ($this->products->existsSlug($storeId, (string) $dto->slug)) {
            throw new ProductSlugTakenException((string) $dto->slug);
        }

        $product = $this->transactionManager->transaction(function () use ($storeId, $dto): ProductResponseDto {
            $product = $this->products->create($storeId, $dto);

            OutboxEvent::record('product.created', [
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
