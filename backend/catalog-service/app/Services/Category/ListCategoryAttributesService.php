<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Exceptions\CategoryNotFoundException;
use App\Repositories\Interfaces\CategoryRepositoryInterface;

final class ListCategoryAttributesService
{
    public function __construct(private readonly CategoryRepositoryInterface $categories) {}

    public function execute(int $storeId, int $categoryId): array
    {
        if ($this->categories->getById($storeId, $categoryId) === null) {
            throw new CategoryNotFoundException;
        }

        return $this->categories->getAttributes($categoryId);
    }
}
