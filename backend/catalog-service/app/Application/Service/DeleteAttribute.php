<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Exception\AttributeNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class DeleteAttribute
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(int $storeId, int $attributeId): void
    {
        if ($this->repository->findOneBy(Entity::Attribute, [['id', '=', $attributeId], ['store_id', '=', $storeId]]) === null) {
            throw new AttributeNotFoundException();
        }

        // attribute_options/category_attributes/product_attribute_values удаляются каскадом по FK.
        $this->repository->delete(Entity::Attribute, $attributeId);
    }
}
