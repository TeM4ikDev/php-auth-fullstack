<?php

declare(strict_types=1);

namespace App\Dto\Stock;

use App\Models\Stock;

final readonly class StockResponseDto
{
    public function __construct(
        public int $productId,
        public int $storeId,
        public int $quantity,
        public int $reserved,
    ) {}

    public static function fromModel(Stock $stock): self
    {
        return new self($stock->product_id, $stock->store_id, $stock->quantity, $stock->reserved);
    }

    public function available(): int
    {
        return $this->quantity - $this->reserved;
    }
}
