<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductSnapshotDto;
use App\Enums\ProductStatus;
use App\Repositories\Interfaces\ProductSnapshotRepositoryInterface;

final class SaveProductSnapshotService
{
    public function __construct(private readonly ProductSnapshotRepositoryInterface $products) {}

    public function execute(ProductSnapshotDto $product): void
    {
        $current = $this->products->lockById($product->productId);

        if ($current !== null && ($current->status === ProductStatus::Deleted->value || $current->occurredAt > $product->occurredAt)) {
            return;
        }

        $this->products->save($product);
    }
}
