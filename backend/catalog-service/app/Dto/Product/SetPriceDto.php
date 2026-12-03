<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class SetPriceDto
{
    public function __construct(
        public int $storeId,
        public int $productId,
        public int $priceMinor,
    ) {}
}
