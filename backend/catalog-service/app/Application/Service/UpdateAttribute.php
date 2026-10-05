<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\AttributeDto;
use App\Domain\Entity;
use App\Domain\Exception\AttributeNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class UpdateAttribute
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    // code/type неизменны после создания — иначе существующие product_attribute_values осиротеют.
    public function handle(int $storeId, int $attributeId, string $name): AttributeDto
    {
        if ($this->repository->findOneBy(Entity::Attribute, [['id', '=', $attributeId], ['store_id', '=', $storeId]]) === null) {
            throw new AttributeNotFoundException();
        }

        $this->repository->update(Entity::Attribute, $attributeId, [
            'name' => $name,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $options = $this->repository->findBy(Entity::AttributeOption, [['attribute_id', '=', $attributeId]], ['position' => 'asc']);

        return AttributeDto::fromRow($this->repository->find(Entity::Attribute, $attributeId), $options);
    }
}
