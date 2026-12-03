<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductResponseDto;
use App\Exceptions\CategoryNotFoundException;
use App\Exceptions\ProductSlugTakenException;
use App\Exceptions\SkuTakenException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\PriceHistoryRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;
use App\Services\Product\AttributeValues\AttributeValueResolver;

final class CreateProductService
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

    public function execute(ProductDto $dto): ProductResponseDto
    {
        $categoryId = (int) $dto->categoryId;

        if ($this->categories->getById($dto->storeId, $categoryId) === null) {
            throw new CategoryNotFoundException;
        }

        if ($this->products->existsSku($dto->storeId, (string) $dto->sku)) {
            throw new SkuTakenException((string) $dto->sku);
        }

        if ($this->products->existsSlug($dto->storeId, (string) $dto->slug)) {
            throw new ProductSlugTakenException((string) $dto->slug);
        }

        $values = $this->attributeValues->resolve($this->categories->getAttributes($categoryId), $dto->attributeValues ?? []);

        $product = $this->transactionManager->transaction(function () use ($dto, $values): ProductResponseDto {
            $product = $this->products->create($dto, $values);
            $this->outbox->record(OutboxEventDto::productCreated($product));
            $this->priceHistory->record($product->id, $product->priceMinor);

            return $product;
        });

        $this->cache->products($dto->storeId)->flush();

        return $product;
    }
}
