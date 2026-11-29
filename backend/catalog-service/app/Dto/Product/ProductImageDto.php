<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductImageDto
{
    public function __construct(
        public int $productId,
        public string $objectKey,
        public string $originalName,
        public string $mime,
        public int $sizeBytes,
        public int $position,
    ) {}

    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'object_key' => $this->objectKey,
            'original_name' => $this->originalName,
            'mime' => $this->mime,
            'size_bytes' => $this->sizeBytes,
            'position' => $this->position,
        ];
    }
}
