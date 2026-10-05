<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Attribute\AttributeValueValidator;
use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;

/**
 * Общая для CreateProduct/UpdateProduct логика валидации и записи product_attribute_values —
 * не самостоятельный use case (нет собственного контроллера), а внутренний коллаборатор, чтобы
 * не дублировать валидацию «обязательный атрибут категории» в двух местах.
 */
final class SyncProductAttributeValues
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    /** @param array<string, mixed> $attributeValues code => значение */
    public function handle(int $categoryId, int $productId, array $attributeValues): void
    {
        $categoryAttributes = $this->repository->findBy(Entity::CategoryAttribute, [['category_id', '=', $categoryId]]);

        $this->repository->deleteBy(Entity::ProductAttributeValue, [['product_id', '=', $productId]]);

        if ($categoryAttributes === []) {
            return;
        }

        $attributeIds = array_map(static fn (array $row): int => (int) $row['attribute_id'], $categoryAttributes);
        $attributes = $this->repository->findBy(Entity::Attribute, [['id', 'IN', $attributeIds]]);

        $attributesByCode = [];
        $attributesById = [];

        foreach ($attributes as $attribute) {
            $attributesByCode[$attribute['code']] = $attribute;
            $attributesById[(int) $attribute['id']] = $attribute;
        }

        $requiredCheck = [];

        foreach ($categoryAttributes as $categoryAttribute) {
            $attribute = $attributesById[(int) $categoryAttribute['attribute_id']];
            $requiredCheck[] = ['code' => $attribute['code'], 'is_required' => (bool) $categoryAttribute['is_required']];
        }

        AttributeValueValidator::assertRequiredProvided($requiredCheck, array_keys($attributeValues));

        foreach ($attributeValues as $code => $value) {
            if (!isset($attributesByCode[$code])) {
                continue;
            }

            $attribute = $attributesByCode[$code];
            $options = $attribute['type'] === 'enum'
                ? $this->repository->findBy(Entity::AttributeOption, [['attribute_id', '=', $attribute['id']]])
                : [];

            $validated = AttributeValueValidator::validate($attribute, $value, $options);

            $this->repository->insert(Entity::ProductAttributeValue, [
                'product_id' => $productId,
                'attribute_id' => $attribute['id'],
                ...$validated,
            ]);
        }
    }
}
