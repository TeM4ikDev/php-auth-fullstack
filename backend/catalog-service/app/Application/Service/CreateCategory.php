<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\CategoryDto;
use App\Domain\Category\ClosurePathCalculator;
use App\Domain\Entity;
use App\Domain\Exception\CategoryNotFoundException;
use App\Domain\Exception\DuplicateKeyException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class CreateCategory
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(int $storeId, ?int $parentId, string $name, string $slug, int $position = 0): CategoryDto
    {
        if ($this->repository->findOneBy(Entity::Category, [['store_id', '=', $storeId], ['slug', '=', $slug]]) !== null) {
            throw new DuplicateKeyException(sprintf('Category slug "%s" is already taken in this store.', $slug));
        }

        $parentAncestry = [];

        if ($parentId !== null) {
            $parent = $this->repository->findOneBy(Entity::Category, [['id', '=', $parentId], ['store_id', '=', $storeId]]);

            if ($parent === null) {
                throw new CategoryNotFoundException('Parent category not found.');
            }

            $parentAncestry = $this->repository->findBy(Entity::CategoryClosure, [['descendant_id', '=', $parentId]]);
        }

        return $this->repository->transaction(function () use ($storeId, $parentId, $name, $slug, $position, $parentAncestry): CategoryDto {
            $now = date('Y-m-d H:i:s');

            $id = $this->repository->insert(Entity::Category, [
                'store_id' => $storeId,
                'parent_id' => $parentId,
                'name' => $name,
                'slug' => $slug,
                'position' => $position,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->repository->insertMany(Entity::CategoryClosure, ClosurePathCalculator::forNewNode($id, $parentAncestry));

            return CategoryDto::fromRow($this->repository->find(Entity::Category, $id));
        });
    }
}
