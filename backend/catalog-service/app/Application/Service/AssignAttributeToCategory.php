<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Exception\AttributeNotFoundException;
use App\Domain\Exception\CategoryNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class AssignAttributeToCategory
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(int $storeId, int $categoryId, int $attributeId, bool $isRequired, int $position = 0): void
    {
        if ($this->repository->findOneBy(Entity::Category, [['id', '=', $categoryId], ['store_id', '=', $storeId]]) === null) {
            throw new CategoryNotFoundException();
        }

        if ($this->repository->findOneBy(Entity::Attribute, [['id', '=', $attributeId], ['store_id', '=', $storeId]]) === null) {
            throw new AttributeNotFoundException();
        }

        $existing = $this->repository->findOneBy(Entity::CategoryAttribute, [
            ['category_id', '=', $categoryId],
            ['attribute_id', '=', $attributeId],
        ]);

        if ($existing !== null) {
            $this->repository->update(Entity::CategoryAttribute, (int) $existing['id'], [
                'is_required' => $isRequired,
                'position' => $position,
            ]);

            return;
        }

        $this->repository->insert(Entity::CategoryAttribute, [
            'category_id' => $categoryId,
            'attribute_id' => $attributeId,
            'is_required' => $isRequired,
            'position' => $position,
        ]);
    }
}
