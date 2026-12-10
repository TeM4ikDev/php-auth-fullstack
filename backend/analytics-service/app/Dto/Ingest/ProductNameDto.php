<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use DateTimeImmutable;

final readonly class ProductNameDto
{
    public function __construct(
        public int $productId,
        public string $name,
        public bool $removed,
        public DateTimeImmutable $occurredAt,
    ) {}
}
