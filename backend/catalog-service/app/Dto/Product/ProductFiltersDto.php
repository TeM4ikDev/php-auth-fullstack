<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Enums\ProductSort;

final readonly class ProductFiltersDto
{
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
        public ?string $search = null,
        public ProductSort $sort = ProductSort::Oldest,
    ) {}
}
