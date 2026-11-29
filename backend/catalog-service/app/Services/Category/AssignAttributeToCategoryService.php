<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Exceptions\AttributeNotFoundException;
use App\Exceptions\CategoryNotFoundException;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;

final class AssignAttributeToCategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly AttributeRepositoryInterface $attributes,
    ) {}

    public function execute(int $storeId, int $categoryId, int $attributeId, bool $isRequired, int $position): void
    {
        if ($this->categories->getById($storeId, $categoryId) === null) {
            throw new CategoryNotFoundException;
        }

        if ($this->attributes->getById($storeId, $attributeId) === null) {
            throw new AttributeNotFoundException;
        }

        $this->categories->assignAttribute($categoryId, $attributeId, $isRequired, $position);
    }
}
