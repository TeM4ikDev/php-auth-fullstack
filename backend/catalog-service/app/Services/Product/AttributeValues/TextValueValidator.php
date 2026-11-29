<?php

declare(strict_types=1);

namespace App\Services\Product\AttributeValues;

use App\Dto\Category\CategoryAttributeResponseDto;
use App\Dto\Product\AttributeValueDto;
use App\Enums\AttributeType;
use App\Exceptions\InvalidAttributeValueException;

final class TextValueValidator implements AttributeValueValidatorInterface
{
    public function type(): AttributeType
    {
        return AttributeType::Text;
    }

    public function validate(CategoryAttributeResponseDto $attribute, mixed $value): AttributeValueDto
    {
        if (! is_string($value) || trim($value) === '') {
            throw new InvalidAttributeValueException($attribute->code, 'a non-empty string');
        }

        return new AttributeValueDto($attribute->attributeId, valueString: $value);
    }
}
