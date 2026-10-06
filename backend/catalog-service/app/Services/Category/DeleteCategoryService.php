<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Repositories\Interfaces\CategoryRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class DeleteCategoryService
{
    public function __construct(private readonly CategoryRepositoryInterface $categories)
    {
    }

    public function execute(int $storeId, int $categoryId): void
    {
        $this->categories->delete($storeId, $categoryId);

        Cache::tags(["store:{$storeId}:categories"])->flush();
    }
}
