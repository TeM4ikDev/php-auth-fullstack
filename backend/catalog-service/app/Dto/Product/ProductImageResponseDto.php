<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Models\ProductImage;

final class ProductImageResponseDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $productId,
        public readonly string $url,
        public readonly int $position,
    ) {
    }

    public static function fromModel(ProductImage $image): self
    {
        return new self($image->id, $image->product_id, '/media/' . $image->object_key, $image->position);
    }
}
