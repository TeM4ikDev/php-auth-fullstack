<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Exceptions\CategoryHasProductsException;
use App\Exceptions\CategoryNotFoundException;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class DeleteCategoryService
{
    public function __construct(private readonly CategoryRepositoryInterface $categories) {}

    public function execute(int $storeId, int $categoryId): void
    {
        if ($this->categories->getById($storeId, $categoryId) === null) {
            throw new CategoryNotFoundException;
        }

        if ($this->categories->hasProducts($categoryId)) {
            throw new CategoryHasProductsException;
        }

        $this->categories->delete($storeId, $categoryId);

        Cache::tags(["store:{$storeId}:categories"])->flush();
    }
}
