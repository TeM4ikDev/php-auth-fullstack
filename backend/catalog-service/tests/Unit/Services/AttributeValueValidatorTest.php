<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Exceptions\InvalidAttributeValueException;
use App\Exceptions\RequiredAttributeMissingException;
use App\Exceptions\UnknownAttributeOptionException;
use App\Exceptions\UnknownAttributeTypeException;
use App\Services\Product\AttributeValueValidator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AttributeValueValidatorTest extends TestCase
{
    #[Test]
    public function it_validates_a_string_value(): void
    {
        $result = AttributeValueValidator::validate(['id' => 1, 'code' => 'material', 'type' => 'string'], 'Cotton');

        self::assertSame(
            ['value_string' => 'Cotton', 'value_number' => null, 'value_bool' => null, 'option_id' => null],
            $result,
        );
    }

    #[Test]
    public function it_rejects_an_empty_string(): void
    {
        $this->expectException(InvalidAttributeValueException::class);

        AttributeValueValidator::validate(['id' => 1, 'code' => 'material', 'type' => 'string'], '   ');
    }

    #[Test]
    public function it_validates_a_numeric_value_including_numeric_strings(): void
    {
        $result = AttributeValueValidator::validate(['id' => 1, 'code' => 'storage_gb', 'type' => 'number'], '128');

        self::assertSame(128.0, $result['value_number']);
    }

    #[Test]
    public function it_rejects_a_non_numeric_value(): void
    {
        $this->expectException(InvalidAttributeValueException::class);

        AttributeValueValidator::validate(['id' => 1, 'code' => 'storage_gb', 'type' => 'number'], 'a lot');
    }

    #[Test]
    public function it_validates_a_boolean_value(): void
    {
        $result = AttributeValueValidator::validate(['id' => 1, 'code' => 'waterproof', 'type' => 'bool'], true);

        self::assertSame(true, $result['value_bool']);
    }

    #[Test]
    public function it_rejects_a_non_boolean_for_bool_type(): void
    {
        $this->expectException(InvalidAttributeValueException::class);

        AttributeValueValidator::validate(['id' => 1, 'code' => 'waterproof', 'type' => 'bool'], 'yes');
    }

    #[Test]
    public function it_resolves_an_enum_value_to_its_option_id(): void
    {
        $options = [['id' => 10, 'value' => 'Red'], ['id' => 11, 'value' => 'Blue']];

        $result = AttributeValueValidator::validate(['id' => 1, 'code' => 'color', 'type' => 'enum'], 'Blue', $options);

        self::assertSame(11, $result['option_id']);
    }

    #[Test]
    public function it_rejects_a_value_outside_the_enum_options(): void
    {
        $this->expectException(UnknownAttributeOptionException::class);

        $options = [['id' => 10, 'value' => 'Red']];
        AttributeValueValidator::validate(['id' => 1, 'code' => 'color', 'type' => 'enum'], 'Green', $options);
    }

    #[Test]
    public function it_rejects_an_unknown_attribute_type(): void
    {
        $this->expectException(UnknownAttributeTypeException::class);

        AttributeValueValidator::validate(['id' => 1, 'code' => 'x', 'type' => 'date'], 'whatever');
    }

    #[Test]
    public function it_requires_required_attributes_to_be_provided(): void
    {
        $this->expectException(RequiredAttributeMissingException::class);

        AttributeValueValidator::assertRequiredProvided(
            [['code' => 'color', 'is_required' => true]],
            providedCodes: [],
        );
    }

    #[Test]
    public function it_allows_optional_attributes_to_be_missing(): void
    {
        AttributeValueValidator::assertRequiredProvided(
            [['code' => 'color', 'is_required' => false]],
            providedCodes: [],
        );
        $this->addToAssertionCount(1);
    }
}
