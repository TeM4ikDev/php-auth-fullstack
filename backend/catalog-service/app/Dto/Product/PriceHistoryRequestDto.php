<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class PriceHistoryRequestDto
{
    public function __construct(
        public int $storeId,
        public string $idOrSlug,
        public int $days,
    ) {}
}
