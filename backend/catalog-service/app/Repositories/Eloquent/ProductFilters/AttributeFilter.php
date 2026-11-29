<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\ProductFilters;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\AttributeOption;
use Closure;
use Illuminate\Database\Eloquent\Builder;

final class AttributeFilter
{
    private const TRUE_VALUES = ['1', 'true', 'yes'];

    public function handle(ProductQuery $query, Closure $next): mixed
    {
        $selected = $query->filters->attributes;

        if ($selected === []) {
            return $next($query);
        }

        $attributes = Attribute::query()
            ->where('store_id', $query->filters->storeId)
            ->whereIn('code', array_map(strval(...), array_keys($selected)))
            ->get()
            ->keyBy('code');

        foreach ($selected as $code => $values) {
            $attribute = $attributes->get($code);

            if ($attribute === null) {
                $query->builder->whereRaw('1 = 0');

                continue;
            }

            $query->builder->whereHas('attributeValues', function (Builder $value) use ($attribute, $values): void {
                $value->where('attribute_id', $attribute->id);
                $this->matchValues($value, $attribute, $values);
            });
        }

        return $next($query);
    }

    private function matchValues(Builder $query, Attribute $attribute, array $values): void
    {
        match (AttributeType::tryFrom($attribute->type)) {
            AttributeType::Option => $query->whereIn(
                'option_id',
                AttributeOption::query()->select('id')->where('attribute_id', $attribute->id)->whereIn('value', $values),
            ),
            AttributeType::Number => $query->whereIn('value_number', array_values(array_filter($values, is_numeric(...)))),
            AttributeType::Boolean => $query->whereIn('value_bool', array_map($this->toBool(...), $values)),
            default => $query->whereIn('value_string', $values),
        };
    }

    private function toBool(string $value): bool
    {
        return in_array(strtolower($value), self::TRUE_VALUES, true);
    }
}
