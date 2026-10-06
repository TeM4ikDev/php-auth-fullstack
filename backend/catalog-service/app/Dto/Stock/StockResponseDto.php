<?php

declare(strict_types=1);

namespace App\Dto\Stock;

use App\Models\Stock;
use App\Services\Stock\StockMath;

final class StockResponseDto
{
    public function __construct(
        public readonly int $productId,
        public readonly int $storeId,
        public readonly int $quantity,
        public readonly int $reserved,
    ) {
    }

    public static function fromModel(Stock $stock): self
    {
        return new self($stock->product_id, $stock->store_id, $stock->quantity, $stock->reserved);
    }

    public function available(): int
    {
        return StockMath::available($this->quantity, $this->reserved);
    }
}
