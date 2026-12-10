<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductDocumentDto
{
    public function __construct(
        public int $productId,
        public int $storeId,
        public ?int $categoryId,
        public string $name,
        public string $slug,
        public string $description,
        public int $priceMinor,
        public string $currency,
        public string $status,
        public array $attributes,
        public ?string $image,
        public int $version,
    ) {}
}
