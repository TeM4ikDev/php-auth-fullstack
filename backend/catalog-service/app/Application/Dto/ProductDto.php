<?php

declare(strict_types=1);

namespace App\Application\Dto;

final class ProductDto
{
    /**
     * @param array<string, mixed> $attributes code => значение
     * @param list<string> $images публичные URL (/media/{objectKey})
     */
    public function __construct(
        public readonly int $id,
        public readonly int $storeId,
        public readonly int $categoryId,
        public readonly string $sku,
        public readonly string $slug,
        public readonly string $name,
        public readonly ?string $description,
        public readonly int $priceMinor,
        public readonly string $currency,
        public readonly string $status,
        public readonly array $attributes = [],
        public readonly array $images = [],
    ) {
    }

    /**
     * @param array<string, mixed> $attributes
     * @param list<string> $images
     */
    public static function fromRow(array $row, array $attributes = [], array $images = []): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['store_id'],
            (int) $row['category_id'],
            (string) $row['sku'],
            (string) $row['slug'],
            (string) $row['name'],
            $row['description'] !== null ? (string) $row['description'] : null,
            (int) $row['price_minor'],
            (string) $row['currency'],
            (string) $row['status'],
            $attributes,
            $images,
        );
    }
}
