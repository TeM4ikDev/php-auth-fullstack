<?php

declare(strict_types=1);

namespace App\Dto\Stock;

final readonly class OrderItemDto
{
    public function __construct(
        public int $productId,
        public int $quantity,
    ) {}

    public function toArray(): array
    {
        return ['productId' => $this->productId, 'quantity' => $this->quantity];
    }
}
