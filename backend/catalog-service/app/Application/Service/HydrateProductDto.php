<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\ProductDto;
use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;

/** Общий для GetProduct/ListProducts/Create/UpdateProduct сборщик ProductDto из нескольких таблиц. */
final class HydrateProductDto
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(array $row): ProductDto
    {
        $productId = (int) $row['id'];

        $values = $this->repository->findBy(Entity::ProductAttributeValue, [['product_id', '=', $productId]]);
        $attributes = $this->resolveAttributeLabels($values);

        $images = $this->repository->findBy(Entity::ProductImage, [['product_id', '=', $productId]], ['position' => 'asc']);
        $imageUrls = array_map(static fn (array $image): string => '/media/' . $image['object_key'], $images);

        return ProductDto::fromRow($row, $attributes, $imageUrls);
    }

    /** @return array<string, mixed> code => значение */
    private function resolveAttributeLabels(array $values): array
    {
        if ($values === []) {
            return [];
        }

        $attributeIds = array_map(static fn (array $row): int => (int) $row['attribute_id'], $values);
        $attributesById = [];

        foreach ($this->repository->findBy(Entity::Attribute, [['id', 'IN', $attributeIds]]) as $attribute) {
            $attributesById[(int) $attribute['id']] = $attribute;
        }

        $optionIds = array_values(array_filter(array_map(
            static fn (array $row): ?int => $row['option_id'] !== null ? (int) $row['option_id'] : null,
            $values,
        )));

        $optionValuesById = [];

        if ($optionIds !== []) {
            foreach ($this->repository->findBy(Entity::AttributeOption, [['id', 'IN', $optionIds]]) as $option) {
                $optionValuesById[(int) $option['id']] = $option['value'];
            }
        }

        $result = [];

        foreach ($values as $row) {
            $attribute = $attributesById[(int) $row['attribute_id']];
            $code = $attribute['code'];

            $result[$code] = match (true) {
                $row['option_id'] !== null => $optionValuesById[(int) $row['option_id']] ?? null,
                $row['value_string'] !== null => $row['value_string'],
                $row['value_number'] !== null => (float) $row['value_number'],
                $row['value_bool'] !== null => (bool) $row['value_bool'],
                default => null,
            };
        }

        return $result;
    }
}
