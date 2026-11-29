<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductFacetDto
{
    public function __construct(
        public string $code,
        public string $name,
        public array $values,
    ) {}
}
