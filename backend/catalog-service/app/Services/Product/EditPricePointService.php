<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Product\EditPricePointDto;
use App\Exceptions\PricePointNotFoundException;
use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\PriceHistoryRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class EditPricePointService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly PriceHistoryRepositoryInterface $priceHistory,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(EditPricePointDto $dto): void
    {
        if ($this->products->getById($dto->storeId, $dto->productId) === null) {
            throw new ProductNotFoundException;
        }

        $point = $this->priceHistory->getById($dto->productId, $dto->pointId)
            ?? throw new PricePointNotFoundException;

        if ($point->priceMinor === $dto->priceMinor) {
            return;
        }

        $this->transactionManager->transaction(function () use ($dto): void {
            $this->priceHistory->updatePoint($dto->pointId, $dto->priceMinor);

            if (! $this->priceHistory->isLatest($dto->productId, $dto->pointId)) {
                return;
            }

            $product = $this->products->updatePrice($dto->storeId, $dto->productId, $dto->priceMinor)
                ?? throw new ProductNotFoundException;

            $this->outbox->record(OutboxEventDto::productUpdated($product));
        });

        $this->cache->products($dto->storeId)->flush();
    }
}
