<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Dto\Product\ProductFacetsFilterDto;
use App\Exceptions\CategoryNotFoundException;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Repositories\Interfaces\ProductFacetRepositoryInterface;

final class ListCategoryAttributeValuesService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly ProductFacetRepositoryInterface $facets,
    ) {}

    public function execute(int $storeId, int $categoryId): array
    {
        if ($this->categories->getById($storeId, $categoryId) === null) {
            throw new CategoryNotFoundException;
        }

        return $this->facets->getList(new ProductFacetsFilterDto($storeId, [$categoryId]));
    }
}
