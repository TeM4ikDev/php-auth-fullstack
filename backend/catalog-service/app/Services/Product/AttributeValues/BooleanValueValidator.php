<?php

declare(strict_types=1);

namespace App\Services\Product\AttributeValues;

use App\Dto\Category\CategoryAttributeResponseDto;
use App\Dto\Product\AttributeValueDto;
use App\Enums\AttributeType;
use App\Exceptions\InvalidAttributeValueException;

final class BooleanValueValidator implements AttributeValueValidatorInterface
{
    public function type(): AttributeType
    {
        return AttributeType::Boolean;
    }

    public function validate(CategoryAttributeResponseDto $attribute, mixed $value): AttributeValueDto
    {
        if (! is_bool($value)) {
            throw new InvalidAttributeValueException($attribute->code, 'a boolean');
        }

        return new AttributeValueDto($attribute->attributeId, valueBool: $value);
    }
}
