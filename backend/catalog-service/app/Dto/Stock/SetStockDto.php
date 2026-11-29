<?php

declare(strict_types=1);

namespace App\Dto\Stock;

final readonly class SetStockDto
{
    public function __construct(
        public int $storeId,
        public int $productId,
        public int $quantity,
    ) {}
}
