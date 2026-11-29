<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Dto\Category\CategoryDto;
use App\Dto\Category\CategoryResponseDto;
use App\Exceptions\CategorySlugTakenException;
use App\Exceptions\ParentCategoryNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class CreateCategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function execute(int $storeId, CategoryDto $dto): CategoryResponseDto
    {
        $slug = (string) $dto->slug;

        if ($this->categories->existsSlug($storeId, $slug)) {
            throw new CategorySlugTakenException($slug);
        }

        $parentAncestry = [];

        if ($dto->parentId !== null) {
            if ($this->categories->getById($storeId, $dto->parentId) === null) {
                throw new ParentCategoryNotFoundException;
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
