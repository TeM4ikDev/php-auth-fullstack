<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Models\OrderItem;

final readonly class OrderItemResponseDto
{
    public function __construct(
        public int $productId,
        public string $name,
        public int $priceMinor,
        public int $quantity,
    ) {}

    public static function fromModel(OrderItem $item): self
    {
        return new self($item->product_id, $item->name, $item->price_minor, $item->quantity);
    }
}
