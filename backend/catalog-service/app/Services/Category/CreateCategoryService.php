<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Dto\Category\CategoryDto;
use App\Dto\Category\CategoryResponseDto;
use App\Exceptions\CategorySlugTakenException;
use App\Exceptions\ParentCategoryNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class CreateCategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly ClosurePathCalculator $closurePaths,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(CategoryDto $dto): CategoryResponseDto
    {
        $slug = (string) $dto->slug;

        if ($this->categories->existsSlug($dto->storeId, $slug)) {
            throw new CategorySlugTakenException($slug);
        }

        $parentAncestry = [];

        if ($dto->parentId !== null) {
            if ($this->categories->getById($dto->storeId, $dto->parentId) === null) {
                throw new ParentCategoryNotFoundException;
            }

            $parentAncestry = $this->categories->getAncestry($dto->parentId);
        }

        $category = $this->transactionManager->transaction(function () use ($dto, $parentAncestry): CategoryResponseDto {
            $category = $this->categories->create($dto);

            $this->categories->insertClosureRows($this->closurePaths->forNewNode($category->id, $parentAncestry));

            return $category;
        });

        $this->cache->categories($dto->storeId)->flush();

        return $category;
    }
}
