<?php

declare(strict_types=1);

namespace App\Dto\Price;

final readonly class PriceHistoryQueryDto
{
    public function __construct(
        public int $storeId,
        public int $productId,
        public int $days,
    ) {}
}
