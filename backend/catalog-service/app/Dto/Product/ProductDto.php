<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductDto
{
    public function __construct(
        public int $storeId,
        public ?int $categoryId = null,
        public ?string $sku = null,
        public ?string $slug = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?int $priceMinor = null,
        public ?string $currency = null,
        public ?string $status = null,
        public ?array $attributeValues = [],
        public bool $hasDescription = true,
    ) {}

    public function withDescription(?string $description): self
    {
        return new self(
            storeId: $this->storeId,
            categoryId: $this->categoryId,
            sku: $this->sku,
            slug: $this->slug,
            name: $this->name,
            description: $description,
            priceMinor: $this->priceMinor,
            currency: $this->currency,
            status: $this->status,
            attributeValues: $this->attributeValues,
            hasDescription: $this->hasDescription,
        );
    }
}
