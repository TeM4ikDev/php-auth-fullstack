<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Stock\StockResponseDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use Illuminate\Support\Facades\Cache;

/** Прямая установка количества администратором — не резерв, не связана с сагой заказа. */
final class SetStockService
{
    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactionManager,
    ) {
    }

    public function execute(int $storeId, int $productId, int $quantity): StockResponseDto
    {
        if ($this->products->getById($storeId, $productId) === null) {
            abort(404, 'Product not found.');
        }

        $stock = $this->transactionManager->transaction(function () use ($storeId, $productId, $quantity): StockResponseDto {
            $stock = $this->stock->setQuantity($storeId, $productId, $quantity);

            OutboxEvent::record('stock.changed', [
                'productId' => $stock->productId,
                'storeId' => $stock->storeId,
                'quantity' => $stock->quantity,
                'reserved' => $stock->reserved,
                'available' => $stock->available(),
            ]);

            return $stock;
        });

        Cache::tags(["store:{$storeId}:products"])->flush();

        return $stock;
    }
}
