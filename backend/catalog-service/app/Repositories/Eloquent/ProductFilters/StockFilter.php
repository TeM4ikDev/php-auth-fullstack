<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\ProductFilters;

use Closure;
use Illuminate\Database\Eloquent\Builder;

final class StockFilter
{
    public function handle(ProductQuery $query, Closure $next): mixed
    {
        $inStock = $query->filters->inStock;

        if ($inStock !== null) {
            $query->builder->whereHas(
                'stock',
                static fn (Builder $stock) => $stock->whereColumn('quantity', $inStock ? '>' : '<=', 'reserved'),
            );
        }

        return $next($query);
    }
}
