<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductFacetsFilterDto
{
    public function __construct(
        public int $storeId,
        public array $categoryIds,
        public ?string $status = null,
    ) {}
}
