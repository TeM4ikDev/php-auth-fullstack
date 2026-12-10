<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use DateTimeImmutable;

final readonly class StockLevelDto
{
    public function __construct(
        public int $productId,
        public int $available,
        public DateTimeImmutable $occurredAt,
    ) {}
}
