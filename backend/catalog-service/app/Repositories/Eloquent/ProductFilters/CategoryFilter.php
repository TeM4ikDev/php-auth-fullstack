<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\ProductFilters;

use App\Models\CategoryClosure;
use Closure;

final class CategoryFilter
{
    public function handle(ProductQuery $query, Closure $next): mixed
    {
        if ($query->filters->categoryIds !== []) {
            $query->builder->whereIn(
                'category_id',
                CategoryClosure::query()->select('descendant_id')->whereIn('ancestor_id', $query->filters->categoryIds),
            );
        }

        return $next($query);
    }
}
