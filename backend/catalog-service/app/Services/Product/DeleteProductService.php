<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class DeleteProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactionManager,
    ) {
    }

    public function execute(int $storeId, int $productId): void
    {
        if ($this->products->getById($storeId, $productId) === null) {
            throw new ProductNotFoundException;
        }

        $this->transactionManager->transaction(function () use ($storeId, $productId): void {
            $this->products->softDelete($storeId, $productId);
            OutboxEvent::record('product.deleted', ['id' => $productId, 'storeId' => $storeId]);
        });

        Cache::tags(["store:{$storeId}:products"])->flush();
    }
}
