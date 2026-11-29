<?php

declare(strict_types=1);

namespace App\Dto\Stock;

final readonly class StockShortageDto
{
    public function __construct(
        public int $productId,
        public int $requested,
        public int $available,
    ) {}

    public function toArray(): array
    {
        return ['productId' => $this->productId, 'requested' => $this->requested, 'available' => $this->available];
    }
}
