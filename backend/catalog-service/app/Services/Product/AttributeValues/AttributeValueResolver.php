<?php

declare(strict_types=1);

namespace App\Services\Product\AttributeValues;

use App\Dto\Category\CategoryAttributeResponseDto;
use App\Dto\Product\AttributeValueDto;
use App\Exceptions\RequiredAttributeMissingException;
use App\Exceptions\UnknownAttributeTypeException;

final class AttributeValueResolver
{
    public function __construct(private readonly array $validators) {}

    public function resolve(array $categoryAttributes, array $values): array
    {
        $values = array_filter($values, static fn (mixed $value): bool => $value !== null);

        $this->assertRequiredProvided($categoryAttributes, array_keys($values));

        $byCode = [];

        foreach ($categoryAttributes as $attribute) {
            $byCode[$attribute->code] = $attribute;
        }

        $resolved = [];

        foreach ($values as $code => $value) {
            if (isset($byCode[$code])) {
                $resolved[] = $this->validate($byCode[$code], $value);
            }
        }

        return $resolved;
    }

    private function assertRequiredProvided(array $categoryAttributes, array $providedCodes): void
    {
        foreach ($categoryAttributes as $attribute) {
            if ($attribute->isRequired && ! in_array($attribute->code, $providedCodes, true)) {
                throw new RequiredAttributeMissingException($attribute->code);
            }
        }
    }

    private function validate(CategoryAttributeResponseDto $attribute, mixed $value): AttributeValueDto
    {
        foreach ($this->validators as $validator) {
            if ($validator->type()->value === $attribute->type) {
                return $validator->validate($attribute, $value);
            }
        }

        throw new UnknownAttributeTypeException($attribute->type);
    }
}
