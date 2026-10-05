<?php

declare(strict_types=1);

namespace App\Domain\Attribute;

use App\Domain\Exception\InvalidAttributeValueException;

final class AttributeValueValidator
{
    /**
     * @param array{id: int, code: string, type: string} $attribute
     * @param list<array{id: int, value: string}> $options только для type=enum
     * @return array{value_string: ?string, value_number: ?float, value_bool: ?bool, option_id: ?int}
     */
    public static function validate(array $attribute, mixed $value, array $options = []): array
    {
        return match ($attribute['type']) {
            'string' => self::validateString($attribute, $value),
            'number' => self::validateNumber($attribute, $value),
            'bool' => self::validateBool($attribute, $value),
            'enum' => self::validateEnum($attribute, $value, $options),
            default => throw new InvalidAttributeValueException(sprintf('Unknown attribute type "%s".', $attribute['type'])),
        };
    }

    /**
     * @param list<array{code: string, is_required: bool}> $categoryAttributes
     * @param list<string> $providedCodes
     */
    public static function assertRequiredProvided(array $categoryAttributes, array $providedCodes): void
    {
        foreach ($categoryAttributes as $categoryAttribute) {
            if ($categoryAttribute['is_required'] && !in_array($categoryAttribute['code'], $providedCodes, true)) {
                throw new InvalidAttributeValueException(sprintf('Attribute "%s" is required.', $categoryAttribute['code']));
            }
        }
    }

    private static function validateString(array $attribute, mixed $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidAttributeValueException(sprintf('Attribute "%s" expects a non-empty string.', $attribute['code']));
        }

        return ['value_string' => $value, 'value_number' => null, 'value_bool' => null, 'option_id' => null];
    }

    private static function validateNumber(array $attribute, mixed $value): array
    {
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            throw new InvalidAttributeValueException(sprintf('Attribute "%s" expects a number.', $attribute['code']));
        }

        return ['value_string' => null, 'value_number' => (float) $value, 'value_bool' => null, 'option_id' => null];
    }

    private static function validateBool(array $attribute, mixed $value): array
    {
        if (!is_bool($value)) {
            throw new InvalidAttributeValueException(sprintf('Attribute "%s" expects a boolean.', $attribute['code']));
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

        throw new InvalidAttributeValueException(sprintf(
            '"%s" is not a valid option for attribute "%s".',
            is_scalar($value) ? (string) $value : gettype($value),
            $attribute['code'],
        ));
    }
}
