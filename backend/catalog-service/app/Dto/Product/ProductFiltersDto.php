<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductFiltersDto
{
    /**
     * @param list<int> $categoryIds products of any of these categories, subcategories included
     * @param array<string, string> $attributes code => значение
     */
    public function __construct(
        public int $storeId,
        public array $categoryIds = [],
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
