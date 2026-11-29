<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Exceptions\InvalidAttributeValueException;
use App\Exceptions\RequiredAttributeMissingException;
use App\Exceptions\UnknownAttributeOptionException;
use App\Exceptions\UnknownAttributeTypeException;

final class AttributeValueValidator
{
    public static function validate(array $attribute, mixed $value, array $options = []): array
    {
        return match ($attribute['type']) {
            'string' => self::validateString($attribute, $value),
            'number' => self::validateNumber($attribute, $value),
            'bool' => self::validateBool($attribute, $value),
            'enum' => self::validateEnum($attribute, $value, $options),
            default => throw new UnknownAttributeTypeException($attribute['type']),
        };
    }

    public static function assertRequiredProvided(array $categoryAttributes, array $providedCodes): void
    {
        foreach ($categoryAttributes as $categoryAttribute) {
            if ($categoryAttribute['is_required'] && !in_array($categoryAttribute['code'], $providedCodes, true)) {
                throw new RequiredAttributeMissingException($categoryAttribute['code']);
            }
        }
    }

    private static function validateString(array $attribute, mixed $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidAttributeValueException($attribute['code'], 'a non-empty string');
        }

        return ['value_string' => $value, 'value_number' => null, 'value_bool' => null, 'option_id' => null];
    }

    private static function validateNumber(array $attribute, mixed $value): array
    {
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            throw new InvalidAttributeValueException($attribute['code'], 'a number');
        }

        return ['value_string' => null, 'value_number' => (float) $value, 'value_bool' => null, 'option_id' => null];
    }

    private static function validateBool(array $attribute, mixed $value): array
    {
        if (!is_bool($value)) {
            throw new InvalidAttributeValueException($attribute['code'], 'a boolean');
        }

        return ['value_string' => null, 'value_number' => null, 'value_bool' => $value, 'option_id' => null];
    }

    private static function validateEnum(array $attribute, mixed $value, array $options): array
    {
        foreach ($options as $option) {
            if ($option['value'] === $value) {
                return ['value_string' => null, 'value_number' => null, 'value_bool' => null, 'option_id' => $option['id']];
            }
        }

        throw new UnknownAttributeOptionException(
            is_scalar($value) ? (string) $value : gettype($value),
            $attribute['code'],
        );
    }
}
