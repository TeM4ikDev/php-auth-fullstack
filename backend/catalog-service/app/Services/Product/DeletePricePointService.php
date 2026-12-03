<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Product\DeletePricePointDto;
use App\Exceptions\LastPricePointException;
use App\Exceptions\PricePointNotFoundException;
use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\PriceHistoryRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class DeletePricePointService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly PriceHistoryRepositoryInterface $priceHistory,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(DeletePricePointDto $dto): void
    {
        if ($this->products->getById($dto->storeId, $dto->productId) === null) {
            throw new ProductNotFoundException;
        }

        if ($this->priceHistory->getById($dto->productId, $dto->pointId) === null) {
            throw new PricePointNotFoundException;
        }

        if ($this->priceHistory->countByProduct($dto->productId) <= 1) {
            throw new LastPricePointException;
        }

        $this->transactionManager->transaction(function () use ($dto): void {
            $wasLatest = $this->priceHistory->isLatest($dto->productId, $dto->pointId);
            $this->priceHistory->delete($dto->pointId);

            if (! $wasLatest) {
                return;
            }

            $latest = $this->priceHistory->getLatest($dto->productId) ?? throw new LastPricePointException;
            $product = $this->products->updatePrice($dto->storeId, $dto->productId, $latest->priceMinor)
                ?? throw new ProductNotFoundException;

            $this->outbox->record(OutboxEventDto::productUpdated($product));
        });

        $this->cache->products($dto->storeId)->flush();
    }
}
