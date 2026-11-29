<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

final readonly class DemoProduct
{
    public function __construct(
        public string $sku,
        public string $name,
        public string $category,
        public string $description,
        public int $priceMinor,
        public int $quantity,
        public array $attributes,
        public array $images,
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            sku: $row['sku'],
            name: $row['name'],
            category: $row['category'],
            description: $row['description'],
            priceMinor: $row['priceMinor'],
            quantity: $row['quantity'],
            attributes: $row['attributes'],
            images: $row['images'],
        );
    }
}
