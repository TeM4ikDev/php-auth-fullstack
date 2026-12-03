<?php

declare(strict_types=1);

namespace App\Dto\Product;

use DateTimeImmutable;

final readonly class PriceHistoryResponseDto
{
    public function __construct(
        public string $currency,
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
        public array $points,
    ) {}
}
