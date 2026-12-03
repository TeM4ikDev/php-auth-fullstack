<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Product\ProductResponseDto;
use App\Dto\Product\SetPriceDto;
use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\PriceHistoryRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class SetProductPriceService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly PriceHistoryRepositoryInterface $priceHistory,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(SetPriceDto $dto): ProductResponseDto
    {
        $current = $this->products->getById($dto->storeId, $dto->productId)
            ?? throw new ProductNotFoundException;

        if ($current->priceMinor === $dto->priceMinor) {
            return $current;
        }

        $product = $this->transactionManager->transaction(function () use ($dto): ProductResponseDto {
            $product = $this->products->updatePrice($dto->storeId, $dto->productId, $dto->priceMinor)
                ?? throw new ProductNotFoundException;

            $this->outbox->record(OutboxEventDto::productUpdated($product));
            $this->priceHistory->record($product->id, $product->priceMinor);

            return $product;
        });

        $this->cache->products($dto->storeId)->flush();

        return $product;
    }
}
