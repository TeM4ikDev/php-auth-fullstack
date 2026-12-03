<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Outbox\OutboxEventDto;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;

final class ProductChangePublisher
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly OutboxRepositoryInterface $outbox,
    ) {}

    public function publishUpdate(int $storeId, int $productId): void
    {
        $product = $this->products->getById($storeId, $productId);

        if ($product !== null) {
            $this->outbox->record(OutboxEventDto::productUpdated($product));
        }
    }
}
