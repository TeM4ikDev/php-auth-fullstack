<?php

declare(strict_types=1);

namespace App\Dto\Order;

final readonly class NewOrderItemDto
{
    public function __construct(
        public int $productId,
        public string $name,
        public int $priceMinor,
        public int $quantity,
    ) {}

    public function totalMinor(): int
    {
        return $this->priceMinor * $this->quantity;
    }

    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'name' => $this->name,
            'price_minor' => $this->priceMinor,
            'quantity' => $this->quantity,
        ];
    }
}
