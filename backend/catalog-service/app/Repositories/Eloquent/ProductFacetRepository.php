<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Product\ProductFacetDto;
use App\Dto\Product\ProductFacetsFilterDto;
use App\Dto\Product\ProductFacetValueDto;
use App\Enums\AttributeType;
use App\Models\CategoryClosure;
use App\Models\ProductAttributeValue;
use App\Repositories\Interfaces\ProductFacetRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ProductFacetRepository implements ProductFacetRepositoryInterface
{
    private const FILTERABLE_TYPES = [AttributeType::Text->value, AttributeType::Option->value, AttributeType::Boolean->value];

    private const MAX_VALUES = 100;

    private const VALUE_SQL = "coalesce(attribute_options.value, product_attribute_values.value_string, case product_attribute_values.value_bool when true then 'true' when false then 'false' end)";

    public function getList(ProductFacetsFilterDto $filter): array
    {
        return $this->countValues($filter)
            ->groupBy('code')
            ->reject(static fn (Collection $rows): bool => $rows->count() > self::MAX_VALUES)
            ->map($this->toFacet(...))
            ->values()
            ->all();
    }

    private function countValues(ProductFacetsFilterDto $filter): Collection
    {
        return ProductAttributeValue::query()
            ->join('products', 'products.id', '=', 'product_attribute_values.product_id')
            ->join('attributes', 'attributes.id', '=', 'product_attribute_values.attribute_id')
            ->leftJoin('attribute_options', 'attribute_options.id', '=', 'product_attribute_values.option_id')
            ->where('products.store_id', $filter->storeId)
            ->when($filter->status !== null, static fn (Builder $query) => $query->where('products.status', $filter->status))
            ->whereNull('products.deleted_at')
            ->whereIn('attributes.type', self::FILTERABLE_TYPES)
            ->when($filter->categoryIds !== [], static fn (Builder $query) => $query->whereIn(
                'products.category_id',
                CategoryClosure::query()->select('descendant_id')->whereIn('ancestor_id', $filter->categoryIds),
            ))
            ->selectRaw('attributes.code, attributes.name, '.self::VALUE_SQL.' as value, count(distinct products.id) as total')
            ->groupBy('attributes.id', 'attributes.code', 'attributes.name')
            ->groupByRaw(self::VALUE_SQL)
            ->orderBy('attributes.id')
            ->toBase()
            ->get();
    }

    private function toFacet(Collection $rows): ProductFacetDto
    {
        $first = $rows->first();

        return new ProductFacetDto(
            code: $first->code,
            name: $first->name,
            values: $rows
                ->whereNotNull('value')
                ->sortBy('value', SORT_NATURAL | SORT_FLAG_CASE)
                ->map(static fn (object $row): ProductFacetValueDto => new ProductFacetValueDto($row->value, (int) $row->total))
                ->values()
                ->all(),
        );
    }
}
