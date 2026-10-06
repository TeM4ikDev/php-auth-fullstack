<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Dto\Category\CategoryDto;
use App\Dto\Category\CategoryResponseDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class UpdateCategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly TransactionManagerInterface $transactionManager,
    ) {
    }

    public function execute(int $storeId, int $categoryId, CategoryDto $dto): CategoryResponseDto
    {
        $category = $this->categories->getById($storeId, $categoryId);

        if ($category === null) {
            abort(404, 'Category not found.');
        }

        if ($this->categories->existsSlug($storeId, (string) $dto->slug, $categoryId)) {
            abort(409, sprintf('Category slug "%s" is already taken in this store.', $dto->slug));
        }

        $updated = $this->transactionManager->transaction(function () use ($category, $storeId, $categoryId, $dto): CategoryResponseDto {
            if ($dto->parentId !== $category->parentId) {
                $this->moveSubtree($storeId, $categoryId, $dto->parentId);
            }

            return $this->categories->update($storeId, $categoryId, $dto);
        });

        Cache::tags(["store:{$storeId}:categories"])->flush();

        return $updated;
    }

    private function moveSubtree(int $storeId, int $categoryId, ?int $newParentId): void
    {
        $subtree = $this->categories->getSubtreeRelativeDepths($categoryId);
        $descendantIds = array_map(static fn (array $row): int => $row['descendant_id'], $subtree);

        $newParentAncestry = [];

        if ($newParentId !== null) {
            if ($this->categories->getById($storeId, $newParentId) === null) {
                abort(404, 'New parent category not found.');
            }

            ClosurePathCalculator::assertNoCycle($categoryId, $newParentId, $descendantIds);

            $newParentAncestry = $this->categories->getAncestry($newParentId);
        }

        $this->categories->deleteExternalClosureRows($descendantIds);
        $this->categories->insertClosureRows(ClosurePathCalculator::forSubtreeMove($subtree, $newParentAncestry));
    }
}
