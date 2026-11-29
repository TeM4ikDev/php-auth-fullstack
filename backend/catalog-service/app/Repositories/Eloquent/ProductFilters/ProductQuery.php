<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\ProductFilters;

use App\Dto\Product\ProductFiltersDto;
use Illuminate\Database\Eloquent\Builder;

final readonly class ProductQuery
{
    public function __construct(
        public Builder $builder,
        public ProductFiltersDto $filters,
    ) {}
}
