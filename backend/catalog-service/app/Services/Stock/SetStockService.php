<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Stock\SetStockDto;
use App\Dto\Stock\StockResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Exceptions\StockBelowReservedException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class SetStockService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(SetStockDto $dto): StockResponseDto
    {
        if ($this->products->getById($dto->storeId, $dto->productId) === null) {
            throw new ProductNotFoundException;
        }

        $stock = $this->transactionManager->transaction(function () use ($dto): StockResponseDto {
            $this->assertCoversReserved($dto);
            $stock = $this->stock->setQuantity($dto);
            $this->outbox->record(OutboxEventDto::stockChanged($stock));

            return $stock;
        });

        $this->cache->products($dto->storeId)->flush();

        return $stock;
    }

    private function assertCoversReserved(SetStockDto $dto): void
    {
        foreach ($this->stock->lockForUpdateByProductIds($dto->storeId, [$dto->productId]) as $current) {
            if ($dto->quantity < $current->reserved) {
                throw new StockBelowReservedException($current->reserved);
            }
        }
    }
}
