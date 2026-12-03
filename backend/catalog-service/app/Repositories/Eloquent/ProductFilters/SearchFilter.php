<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\ProductFilters;

use Closure;
use Illuminate\Database\Eloquent\Builder;

final class SearchFilter
{
    private const LIKE_WILDCARDS = '\\%_';

    private const MAX_ID_LENGTH = 18;

    public function handle(ProductQuery $query, Closure $next): mixed
    {
        $search = $query->filters->search;

        if ($search !== null) {
            $pattern = '%'.addcslashes($search, self::LIKE_WILDCARDS).'%';

            $query->builder->where(function (Builder $product) use ($pattern, $search): void {
                $product->where('name', 'ilike', $pattern)->orWhere('sku', 'ilike', $pattern);

                if (ctype_digit($search) && strlen($search) <= self::MAX_ID_LENGTH) {
                    $product->orWhere('id', (int) $search);
                }
            });
        }

        return $next($query);
    }
}
