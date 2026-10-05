<?php

declare(strict_types=1);

namespace App\Application\Dto;

final class ProductFilter
{
    /** @param array<string, string> $attributes code => значение */
    public function __construct(
        public readonly int $storeId,
        public readonly ?int $categoryId = null,
        public readonly ?int $minPriceMinor = null,
        public readonly ?int $maxPriceMinor = null,
        public readonly ?bool $inStock = null,
        public readonly array $attributes = [],
        public readonly ?string $status = null,
        public readonly int $page = 1,
        public readonly int $perPage = 20,
    ) {
    }
}
