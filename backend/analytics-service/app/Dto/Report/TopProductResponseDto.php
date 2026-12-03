<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class TopProductResponseDto
{
    public function __construct(
        public int $productId,
        public string $name,
        public string $currency,
        public int $units,
        public int $revenueMinor,
    ) {}
}
