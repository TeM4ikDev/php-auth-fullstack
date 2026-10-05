<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\ProductFilter;
use App\Application\Dto\ProductListDto;
use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Domain\Stock\StockMath;

final class ListProducts
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly HydrateProductDto $hydrate,
    ) {
    }

    public function handle(ProductFilter $filter): ProductListDto
    {
        $criteria = [['store_id', '=', $filter->storeId], ['deleted_at', 'IS', null]];

        if ($filter->status !== null) {
            $criteria[] = ['status', '=', $filter->status];
        }

        if ($filter->minPriceMinor !== null) {
            $criteria[] = ['price_minor', '>=', $filter->minPriceMinor];
        }

        if ($filter->maxPriceMinor !== null) {
            $criteria[] = ['price_minor', '<=', $filter->maxPriceMinor];
        }

        if ($filter->categoryId !== null) {
            $categoryIds = array_map(
                static fn (array $row): int => (int) $row['descendant_id'],
                $this->repository->findBy(Entity::CategoryClosure, [['ancestor_id', '=', $filter->categoryId]]),
            );

            if ($categoryIds === []) {
                return new ProductListDto([], 0, $filter->page, $filter->perPage);
            }

            $criteria[] = ['category_id', 'IN', $categoryIds];
        }

        $candidateIds = null;

        if ($filter->attributes !== []) {
            $candidateIds = $this->filterByAttributes($filter->storeId, $filter->attributes, $candidateIds);

            if ($candidateIds === []) {
                return new ProductListDto([], 0, $filter->page, $filter->perPage);
            }
        }

        if ($filter->inStock !== null) {
            $candidateIds = $this->filterByStock($filter->storeId, $filter->inStock, $candidateIds);

            if ($candidateIds === []) {
                return new ProductListDto([], 0, $filter->page, $filter->perPage);
            }
        }

        if ($candidateIds !== null) {
            $criteria[] = ['id', 'IN', $candidateIds];
        }

        $total = $this->repository->countBy(Entity::Product, $criteria);

        $rows = $this->repository->findBy(
            Entity::Product,
            $criteria,
            ['id' => 'asc'],
            limit: $filter->perPage,
            offset: ($filter->page - 1) * $filter->perPage,
        );

        $items = array_map(fn (array $row) => $this->hydrate->handle($row), $rows);

        return new ProductListDto($items, $total, $filter->page, $filter->perPage);
    }

    /**
     * @param array<string, string> $attributeFilters code => значение
     * @param ?list<int> $candidateIds
     * @return list<int>
     */
    private function filterByAttributes(int $storeId, array $attributeFilters, ?array $candidateIds): array
    {
        foreach ($attributeFilters as $code => $value) {
            $attribute = $this->repository->findOneBy(Entity::Attribute, [['store_id', '=', $storeId], ['code', '=', $code]]);

            if ($attribute === null) {
                return [];
            }

            $valueCriteria = $this->valueCriteriaForAttribute($attribute, $value);

            if ($valueCriteria === null) {
                return [];
            }

            $matchingProductIds = array_map(
                static fn (array $row): int => (int) $row['product_id'],
                $this->repository->findBy(Entity::ProductAttributeValue, [
                    ['attribute_id', '=', $attribute['id']],
                    ...$valueCriteria,
                ]),
            );

            $candidateIds = $candidateIds === null ? $matchingProductIds : array_values(array_intersect($candidateIds, $matchingProductIds));

            if ($candidateIds === []) {
                return [];
            }
        }

        return $candidateIds ?? [];
    }

    /** @return ?list<array{string, string, mixed}> */
    private function valueCriteriaForAttribute(array $attribute, string $value): ?array
    {
        if ($attribute['type'] === 'enum') {
            $option = $this->repository->findOneBy(Entity::AttributeOption, [['attribute_id', '=', $attribute['id']], ['value', '=', $value]]);

            return $option === null ? null : [['option_id', '=', $option['id']]];
        }

        if ($attribute['type'] === 'number') {
            return is_numeric($value) ? [['value_number', '=', (float) $value]] : null;
        }

        if ($attribute['type'] === 'bool') {
            return [['value_bool', '=', in_array(strtolower($value), ['1', 'true', 'yes'], true)]];
        }

        return [['value_string', '=', $value]];
    }

    /**
     * @param ?list<int> $candidateIds
     * @return list<int>
     */
    private function filterByStock(int $storeId, bool $wantInStock, ?array $candidateIds): array
    {
        $stockCriteria = [['store_id', '=', $storeId]];

        if ($candidateIds !== null) {
            $stockCriteria[] = ['product_id', 'IN', $candidateIds];
        }

        $matching = [];

        foreach ($this->repository->findBy(Entity::Stock, $stockCriteria) as $row) {
            $available = StockMath::available((int) $row['quantity'], (int) $row['reserved']);
            $inStock = $available > 0;

            if ($inStock === $wantInStock) {
                $matching[] = (int) $row['product_id'];
            }
        }

        return $matching;
    }
}
