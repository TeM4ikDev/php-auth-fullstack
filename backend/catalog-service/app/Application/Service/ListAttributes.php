<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\AttributeDto;
use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;

final class ListAttributes
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    /** @return list<AttributeDto> */
    public function handle(int $storeId): array
    {
        $attributes = $this->repository->findBy(Entity::Attribute, [['store_id', '=', $storeId]], ['name' => 'asc']);

        if ($attributes === []) {
            return [];
        }

        $attributeIds = array_map(static fn (array $row): int => (int) $row['id'], $attributes);
        $options = $this->repository->findBy(Entity::AttributeOption, [['attribute_id', 'IN', $attributeIds]], ['position' => 'asc']);

        $optionsByAttributeId = [];

        foreach ($options as $option) {
            $optionsByAttributeId[(int) $option['attribute_id']][] = ['id' => (int) $option['id'], 'value' => $option['value']];
        }

        return array_map(
            static fn (array $row) => AttributeDto::fromRow($row, $optionsByAttributeId[(int) $row['id']] ?? []),
            $attributes,
        );
    }
}
