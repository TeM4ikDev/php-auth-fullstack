<?php

declare(strict_types=1);

namespace App\Application\Dto;

use App\Domain\Stock\StockMath;

final class StockDto
{
    public function __construct(
        public readonly int $productId,
        public readonly int $storeId,
        public readonly int $quantity,
        public readonly int $reserved,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['product_id'],
            (int) $row['store_id'],
            (int) $row['quantity'],
            (int) $row['reserved'],
        );
    }

    public function available(): int
    {
        return StockMath::available($this->quantity, $this->reserved);
    }
}
