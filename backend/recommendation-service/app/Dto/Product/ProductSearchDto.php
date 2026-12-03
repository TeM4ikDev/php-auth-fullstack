<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Dto\Chat\ChatFiltersDto;

final readonly class ProductSearchDto
{
    public function __construct(
        public int $storeId,
        public array $embedding,
        public ChatFiltersDto $filters,
        public int $limit,
    ) {}
}
