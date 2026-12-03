<?php

declare(strict_types=1);

namespace App\Dto\Price;

final readonly class PricePointResponseDto
{
    public function __construct(
        public int $priceMinor,
        public string $recordedAt,
    ) {}
}
