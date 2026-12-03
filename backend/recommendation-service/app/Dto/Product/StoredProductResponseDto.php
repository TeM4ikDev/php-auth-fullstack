<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class StoredProductResponseDto
{
    public function __construct(
        public int $productId,
        public ?int $categoryId,
        public string $status,
        public int $productVersion,
        public int $stockVersion,
        public string $content,
    ) {}
}
