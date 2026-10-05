<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\CategoryDto;
use App\Domain\Category\ClosurePathCalculator;
use App\Domain\Entity;
use App\Domain\Exception\CategoryNotFoundException;
use App\Domain\Exception\DuplicateKeyException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class UpdateCategory
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(int $storeId, int $categoryId, string $name, string $slug, ?int $parentId): CategoryDto
    {
        $category = $this->repository->findOneBy(Entity::Category, [['id', '=', $categoryId], ['store_id', '=', $storeId]]);

        if ($category === null) {
            throw new CategoryNotFoundException();
        }

        $duplicate = $this->repository->findOneBy(Entity::Category, [
            ['store_id', '=', $storeId],
            ['slug', '=', $slug],
            ['id', '!=', $categoryId],
        ]);

        if ($duplicate !== null) {
            throw new DuplicateKeyException(sprintf('Category slug "%s" is already taken in this store.', $slug));
        }

        return $this->repository->transaction(function () use ($category, $storeId, $categoryId, $name, $slug, $parentId): CategoryDto {
            $currentParentId = $category['parent_id'] !== null ? (int) $category['parent_id'] : null;

            if ($parentId !== $currentParentId) {
                $this->moveSubtree($storeId, $categoryId, $parentId);
            }

            $this->repository->update(Entity::Category, $categoryId, [
                'name' => $name,
                'slug' => $slug,
                'parent_id' => $parentId,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return CategoryDto::fromRow($this->repository->find(Entity::Category, $categoryId));
        });
    }

    private function moveSubtree(int $storeId, int $categoryId, ?int $newParentId): void
    {
        $subtree = $this->repository->findBy(Entity::CategoryClosure, [['ancestor_id', '=', $categoryId]]);
        $descendantIds = array_map(static fn (array $row): int => (int) $row['descendant_id'], $subtree);

        $newParentAncestry = [];

        if ($newParentId !== null) {
            $newParent = $this->repository->findOneBy(Entity::Category, [['id', '=', $newParentId], ['store_id', '=', $storeId]]);

            if ($newParent === null) {
                throw new CategoryNotFoundException('New parent category not found.');
            }

            ClosurePathCalculator::assertNoCycle($categoryId, $newParentId, $descendantIds);

            $newParentAncestry = $this->repository->findBy(Entity::CategoryClosure, [['descendant_id', '=', $newParentId]]);
        }

        $relativeDepths = array_map(
            static fn (array $row): array => ['descendant_id' => (int) $row['descendant_id'], 'depth' => (int) $row['depth']],
            $subtree,
        );

        // Старые внешние строки (предок снаружи поддерева -> узел внутри) больше не актуальны —
        // внутренние связи поддерева (включая self-строки) переносом родителя не затрагиваются.
        $this->repository->deleteBy(Entity::CategoryClosure, [
            ['descendant_id', 'IN', $descendantIds],
            ['ancestor_id', 'NOT IN', $descendantIds],
        ]);

        $newRows = ClosurePathCalculator::forSubtreeMove($relativeDepths, $newParentAncestry);

        if ($newRows !== []) {
            $this->repository->insertMany(Entity::CategoryClosure, $newRows);
        }
    }
}
