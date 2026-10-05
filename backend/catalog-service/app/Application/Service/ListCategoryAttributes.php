<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\CategoryAttributeDto;
use App\Domain\Entity;
use App\Domain\Exception\CategoryNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

/** Набор атрибутов, привязанных к категории — источник динамических полей формы товара в админке. */
final class ListCategoryAttributes
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    /** @return list<CategoryAttributeDto> */
    public function handle(int $storeId, int $categoryId): array
    {
        if ($this->repository->findOneBy(Entity::Category, [['id', '=', $categoryId], ['store_id', '=', $storeId]]) === null) {
            throw new CategoryNotFoundException();
        }

        $categoryAttributes = $this->repository->findBy(Entity::CategoryAttribute, [['category_id', '=', $categoryId]], ['position' => 'asc']);

        if ($categoryAttributes === []) {
            return [];
        }

        $attributeIds = array_map(static fn (array $row): int => (int) $row['attribute_id'], $categoryAttributes);
        $attributesById = [];

        foreach ($this->repository->findBy(Entity::Attribute, [['id', 'IN', $attributeIds]]) as $attribute) {
            $attributesById[(int) $attribute['id']] = $attribute;
        }

        $result = [];

        foreach ($categoryAttributes as $categoryAttribute) {
            $attribute = $attributesById[(int) $categoryAttribute['attribute_id']] ?? null;

            if ($attribute === null) {
                continue;
            }

            $options = $attribute['type'] === 'enum' ? $this->resolveOptions((int) $attribute['id']) : [];

            $result[] = new CategoryAttributeDto(
                (int) $attribute['id'],
                (string) $attribute['code'],
                (string) $attribute['name'],
                (string) $attribute['type'],
                $options,
                (bool) $categoryAttribute['is_required'],
                (int) $categoryAttribute['position'],
            );
        }

        return $result;
    }

    /** @return list<array{id: int, value: string}> */
    private function resolveOptions(int $attributeId): array
    {
        return array_map(
            static fn (array $option): array => ['id' => (int) $option['id'], 'value' => (string) $option['value']],
            $this->repository->findBy(Entity::AttributeOption, [['attribute_id', '=', $attributeId]]),
        );
    }
}
