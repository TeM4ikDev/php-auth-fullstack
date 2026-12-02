<?php

declare(strict_types=1);

namespace App\Dto\Product;

use DateTimeImmutable;

final readonly class ProductSnapshotDto
{
    public function __construct(
        public int $productId,
        public int $storeId,
        public string $name,
        public int $priceMinor,
        public string $currency,
        public string $status,
        public DateTimeImmutable $occurredAt,
    ) {}

    public function toArray(): array
    {
        return [
            'store_id' => $this->storeId,
            'name' => $this->name,
            'price_minor' => $this->priceMinor,
            'currency' => $this->currency,
            'status' => $this->status,
            'source_occurred_at' => $this->occurredAt,
        ];
    }
}
