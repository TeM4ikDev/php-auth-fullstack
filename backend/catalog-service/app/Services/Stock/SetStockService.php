<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Stock\StockResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class SetStockService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
    ) {
    }

    public function execute(int $storeId, int $productId, int $quantity): StockResponseDto
    {
        if ($this->products->getById($storeId, $productId) === null) {
            throw new ProductNotFoundException;
        }

        $stock = $this->transactionManager->transaction(function () use ($storeId, $productId, $quantity): StockResponseDto {
            $stock = $this->stock->setQuantity($storeId, $productId, $quantity);

            $this->outbox->record(OutboxEventDto::stockChanged($stock));

            return $stock;
        });

        Cache::tags(["store:{$storeId}:products"])->flush();

        return $stock;
    }
}
