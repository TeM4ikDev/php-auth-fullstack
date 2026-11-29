<?php

declare(strict_types=1);

namespace App\Services\Product\AttributeValues;

use App\Dto\Category\CategoryAttributeResponseDto;
use App\Dto\Product\AttributeValueDto;
use App\Enums\AttributeType;
use App\Exceptions\InvalidAttributeValueException;

final class NumberValueValidator implements AttributeValueValidatorInterface
{
    public function type(): AttributeType
    {
        return AttributeType::Number;
    }

    public function validate(CategoryAttributeResponseDto $attribute, mixed $value): AttributeValueDto
    {
        if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
            throw new InvalidAttributeValueException($attribute->code, 'a number');
        }

        return new AttributeValueDto($attribute->attributeId, valueNumber: (float) $value);
    }
}
