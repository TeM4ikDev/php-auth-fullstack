<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Dto\Category\CategoryDto;
use App\Dto\Category\CategoryResponseDto;
use App\Dto\Category\CategorySubtreeNodeDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Exceptions\CategoryNotFoundException;
use App\Exceptions\CategorySlugTakenException;
use App\Exceptions\ParentCategoryNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class UpdateCategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly ClosurePathCalculator $closurePaths,
        private readonly CatalogCache $cache,
        private readonly OutboxRepositoryInterface $outbox,
    ) {}

    public function execute(int $categoryId, CategoryDto $dto): CategoryResponseDto
    {
        $category = $this->categories->getById($dto->storeId, $categoryId)
            ?? throw new CategoryNotFoundException;

        if (! $dto->hasParent) {
            $dto = $dto->withParent($category->parentId);
        }

        $slug = (string) $dto->slug;

        if ($this->categories->existsSlug($dto->storeId, $slug, $categoryId)) {
            throw new CategorySlugTakenException($slug);
        }

        $updated = $this->transactionManager->transaction(function () use ($category, $categoryId, $dto): CategoryResponseDto {
            if ($dto->parentId !== $category->parentId) {
                $this->moveSubtree($categoryId, $dto);
            }

            $updated = $this->categories->update($categoryId, $dto)
                ?? throw new CategoryNotFoundException;
            $this->outbox->record(OutboxEventDto::categoryUpdated($updated));

            return $updated;
        });

        $this->cache->categories($dto->storeId)->flush();
        $this->cache->products($dto->storeId)->flush();

        return $updated;
    }

    private function moveSubtree(int $categoryId, CategoryDto $dto): void
    {
        $subtree = $this->categories->getSubtreeRelativeDepths($categoryId);
        $descendantIds = array_map(static fn (CategorySubtreeNodeDto $node): int => $node->descendantId, $subtree);
        $newParentAncestry = [];

        if ($dto->parentId !== null) {
            if ($this->categories->getById($dto->storeId, $dto->parentId) === null) {
                throw new ParentCategoryNotFoundException;
            }

            $this->closurePaths->assertNoCycle($categoryId, $dto->parentId, $descendantIds);
            $newParentAncestry = $this->categories->getAncestry($dto->parentId);
        }

        $this->categories->deleteExternalClosureRows($descendantIds);
        $this->categories->insertClosureRows($this->closurePaths->forSubtreeMove($subtree, $newParentAncestry));
    }
}
