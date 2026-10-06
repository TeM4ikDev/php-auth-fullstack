<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductDto
{
    /** @param array<string, mixed> $attributeValues code => значение */
    public function __construct(
        public ?int $categoryId = null,
        public ?string $sku = null,
        public ?string $slug = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?int $priceMinor = null,
        public ?string $currency = null,
        public ?string $status = null,
        public array $attributeValues = [],
    ) {
    }
}
