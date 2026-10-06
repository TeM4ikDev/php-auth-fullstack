<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductFiltersDto
{
    /** @param array<string, string> $attributes code => значение */
    public function __construct(
        public int $storeId,
        public ?int $categoryId = null,
        public ?int $minPriceMinor = null,
        public ?int $maxPriceMinor = null,
        public ?bool $inStock = null,
        public array $attributes = [],
        public ?string $status = null,
        public int $page = 1,
        public int $perPage = 20,
    ) {
    }
}
