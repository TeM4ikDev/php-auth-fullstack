<?php

declare(strict_types=1);

namespace App\Dto\Stock;

final readonly class NewStockReservationDto
{
    public function __construct(
        public string $orderId,
        public int $productId,
        public int $storeId,
        public int $quantity,
        public string $expiresAt,
    ) {}

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'product_id' => $this->productId,
            'store_id' => $this->storeId,
            'quantity' => $this->quantity,
            'expires_at' => $this->expiresAt,
        ];
    }
}
