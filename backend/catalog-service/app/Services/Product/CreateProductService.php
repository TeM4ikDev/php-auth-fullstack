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
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class CreateProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CategoryRepositoryInterface $categories,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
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

            $this->outbox->record(OutboxEventDto::productCreated($product));

            return $product;
        });

        Cache::tags(["store:{$storeId}:products"])->flush();

        return $product;
    }
}
