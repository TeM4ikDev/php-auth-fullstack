<?php

declare(strict_types=1);

namespace App\Dto\Price;

use DateTimeImmutable;

final readonly class PricePointDto
{
    public function __construct(
        public int $priceMinor,
        public DateTimeImmutable $recordedAt,
    ) {}
}
