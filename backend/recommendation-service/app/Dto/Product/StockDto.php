<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class StockDto
{
    public function __construct(
        public int $productId,
        public int $storeId,
        public int $available,
        public int $version,
    ) {}
}
