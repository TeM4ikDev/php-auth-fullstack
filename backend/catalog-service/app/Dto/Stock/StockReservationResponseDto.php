<?php

declare(strict_types=1);

namespace App\Dto\Stock;

use App\Models\StockReservation;

final readonly class StockReservationResponseDto
{
    public function __construct(
        public int $id,
        public int $productId,
        public int $storeId,
        public int $quantity,
    ) {}

    public static function fromModel(StockReservation $reservation): self
    {
        return new self($reservation->id, $reservation->product_id, $reservation->store_id, $reservation->quantity);
    }
}
