<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\ProductFilters;

use Closure;

final class PriceFilter
{
    public function handle(ProductQuery $query, Closure $next): mixed
    {
        if ($query->filters->minPriceMinor !== null) {
            $query->builder->where('price_minor', '>=', $query->filters->minPriceMinor);
        }

        if ($query->filters->maxPriceMinor !== null) {
            $query->builder->where('price_minor', '<=', $query->filters->maxPriceMinor);
        }

        return $next($query);
    }
}
