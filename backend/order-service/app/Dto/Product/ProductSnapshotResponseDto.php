<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Models\ProductSnapshot;
use DateTimeImmutable;

final readonly class ProductSnapshotResponseDto
{
    public function __construct(
        public int $productId,
        public int $storeId,
        public string $name,
        public int $priceMinor,
        public string $currency,
        public string $status,
        public DateTimeImmutable $occurredAt,
    ) {}

    public static function fromModel(ProductSnapshot $product): self
    {
        assert($product->source_occurred_at !== null);

        return new self(
            $product->product_id,
            $product->store_id,
            $product->name,
            $product->price_minor,
            $product->currency,
            $product->status,
            $product->source_occurred_at->toDateTimeImmutable(),
        );
    }
}
