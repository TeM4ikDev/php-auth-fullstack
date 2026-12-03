<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductFiltersDto
{
    public function __construct(
        public int $storeId,
        public array $categoryIds = [],
        public ?string $status = null,
        public int $page = 1,
        public int $perPage = 20,
        public ?string $search = null,
    ) {}
}
