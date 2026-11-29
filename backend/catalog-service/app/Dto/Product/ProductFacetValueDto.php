<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductFacetValueDto
{
    public function __construct(
        public string $value,
        public int $count,
    ) {}
}
