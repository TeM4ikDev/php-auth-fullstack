<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

final readonly class OrderLineDto
{
    public function __construct(
        public int $productId,
        public string $name,
        public int $quantity,
        public int $priceMinor,
    ) {}
}
