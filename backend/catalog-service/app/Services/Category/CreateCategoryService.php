<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Dto\Category\CategoryDto;
use App\Dto\Category\CategoryResponseDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class CreateCategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly TransactionManagerInterface $transactionManager,
    ) {
    }

    public function execute(int $storeId, CategoryDto $dto): CategoryResponseDto
    {
        if ($this->categories->existsSlug($storeId, (string) $dto->slug)) {
            abort(409, sprintf('Category slug "%s" is already taken in this store.', $dto->slug));
        }

        $parentAncestry = [];

        if ($dto->parentId !== null) {
            if ($this->categories->getById($storeId, $dto->parentId) === null) {
                abort(404, 'Parent category not found.');
            }

            $parentAncestry = $this->categories->getAncestry($dto->parentId);
        }

        $category = $this->transactionManager->transaction(function () use ($storeId, $dto, $parentAncestry): CategoryResponseDto {
            $category = $this->categories->create($storeId, $dto);
            $this->categories->insertClosureRows(ClosurePathCalculator::forNewNode($category->id, $parentAncestry));

            return $category;
        });

        Cache::tags(["store:{$storeId}:categories"])->flush();

        return $category;
    }
}
