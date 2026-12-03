<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\PriceHistoryRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;
use App\Services\Product\AttributeValues\AttributeValueResolver;

final class UpdateProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CategoryRepositoryInterface $categories,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly AttributeValueResolver $attributeValues,
        private readonly CatalogCache $cache,
        private readonly PriceHistoryRepositoryInterface $priceHistory,
    ) {}

    public function execute(int $productId, ProductDto $dto): ProductResponseDto
    {
        $current = $this->products->getById($dto->storeId, $productId)
            ?? throw new ProductNotFoundException;

        if (! $dto->hasDescription) {
            $dto = $dto->withDescription($current->description);
        }

        $values = $dto->attributeValues === null
            ? null
            : $this->attributeValues->resolve($this->categories->getAttributes($current->categoryId), $dto->attributeValues);

        $product = $this->transactionManager->transaction(function () use ($productId, $dto, $values, $current): ProductResponseDto {
            $product = $this->products->update($productId, $dto, $values)
                ?? throw new ProductNotFoundException;

            $this->outbox->record(OutboxEventDto::productUpdated($product));

            if ($product->priceMinor !== $current->priceMinor) {
                $this->priceHistory->record($product->id, $product->priceMinor);
            }

            return $product;
        });

        $this->cache->products($dto->storeId)->flush();

        return $product;
    }
}
