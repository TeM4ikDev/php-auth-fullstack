<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\ProductFilters;

use Closure;

final class StatusFilter
{
    public function handle(ProductQuery $query, Closure $next): mixed
    {
        if ($query->filters->status !== null) {
            $query->builder->where('status', $query->filters->status);
        }

        return $next($query);
    }
}
