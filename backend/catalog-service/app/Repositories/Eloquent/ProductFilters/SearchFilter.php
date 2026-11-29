<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\ProductFilters;

use Closure;
use Illuminate\Database\Eloquent\Builder;

final class SearchFilter
{
    private const LIKE_WILDCARDS = '\\%_';

    public function handle(ProductQuery $query, Closure $next): mixed
    {
        $search = $query->filters->search;

        if ($search !== null) {
            $pattern = '%'.addcslashes($search, self::LIKE_WILDCARDS).'%';

            $query->builder->where(
                static fn (Builder $product) => $product->where('name', 'ilike', $pattern)->orWhere('sku', 'ilike', $pattern),
            );
        }

        return $next($query);
    }
}
