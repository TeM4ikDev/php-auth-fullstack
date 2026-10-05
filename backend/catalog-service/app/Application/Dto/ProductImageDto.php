<?php

declare(strict_types=1);

namespace App\Application\Dto;

final class ProductImageDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $productId,
        public readonly string $url,
        public readonly int $position,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['product_id'],
            '/media/' . $row['object_key'],
            (int) $row['position'],
        );
    }
}
