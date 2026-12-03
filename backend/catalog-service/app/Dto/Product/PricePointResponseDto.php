<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Models\ProductPriceHistory;
use DateTimeImmutable;

final readonly class PricePointResponseDto
{
    public function __construct(
        public int $priceMinor,
        public DateTimeImmutable $recordedAt,
        public ?int $id = null,
    ) {}

    public static function fromModel(ProductPriceHistory $point): self
    {
        assert($point->recorded_at !== null);

        return new self($point->price_minor, $point->recorded_at->toDateTimeImmutable(), $point->id);
    }
}
