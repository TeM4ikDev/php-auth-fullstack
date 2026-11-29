<?php

declare(strict_types=1);

namespace App\Services\Product\AttributeValues;

use App\Dto\Category\CategoryAttributeResponseDto;
use App\Dto\Product\AttributeValueDto;
use App\Enums\AttributeType;
use App\Exceptions\UnknownAttributeOptionException;

final class OptionValueValidator implements AttributeValueValidatorInterface
{
    public function type(): AttributeType
    {
        return AttributeType::Option;
    }

    public function validate(CategoryAttributeResponseDto $attribute, mixed $value): AttributeValueDto
    {
        foreach ($attribute->options as $option) {
            if ($option->value === $value) {
                return new AttributeValueDto($attribute->attributeId, optionId: $option->id);
            }
        }

        throw new UnknownAttributeOptionException(
            is_scalar($value) ? (string) $value : gettype($value),
            $attribute->code,
        );
    }
}
