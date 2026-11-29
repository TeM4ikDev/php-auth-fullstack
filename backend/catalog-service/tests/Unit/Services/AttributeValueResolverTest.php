<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Dto\Attribute\AttributeOptionResponseDto;
use App\Dto\Category\CategoryAttributeResponseDto;
use App\Dto\Product\AttributeValueDto;
use App\Exceptions\InvalidAttributeValueException;
use App\Exceptions\RequiredAttributeMissingException;
use App\Exceptions\UnknownAttributeOptionException;
use App\Exceptions\UnknownAttributeTypeException;
use App\Services\Product\AttributeValues\AttributeValueResolver;
use App\Services\Product\AttributeValues\BooleanValueValidator;
use App\Services\Product\AttributeValues\NumberValueValidator;
use App\Services\Product\AttributeValues\OptionValueValidator;
use App\Services\Product\AttributeValues\TextValueValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AttributeValueResolverTest extends TestCase
{
    #[Test]
    #[DataProvider('validValues')]
    public function it_stores_a_value_in_the_column_of_its_type(string $type, mixed $input, AttributeValueDto $expected): void
    {
        self::assertEquals([$expected], $this->resolver()->resolve([$this->attribute($type)], ['x' => $input]));
    }

    public static function validValues(): array
    {
        return [
            'text' => ['string', 'Cotton', new AttributeValueDto(1, valueString: 'Cotton')],
            'number from string' => ['number', '128', new AttributeValueDto(1, valueNumber: 128.0)],
            'boolean' => ['bool', true, new AttributeValueDto(1, valueBool: true)],
            'option' => ['enum', 'Blue', new AttributeValueDto(1, optionId: 11)],
        ];
    }

    #[Test]
    #[DataProvider('invalidValues')]
    public function it_rejects_a_value_that_does_not_match_the_type(string $type, mixed $input, string $exception): void
    {
        $this->expectException($exception);

        $this->resolver()->resolve([$this->attribute($type)], ['x' => $input]);
    }

    public static function invalidValues(): array
    {
        return [
            'blank text' => ['string', '   ', InvalidAttributeValueException::class],
            'not a number' => ['number', 'a lot', InvalidAttributeValueException::class],
            'not a boolean' => ['bool', 'yes', InvalidAttributeValueException::class],
            'unknown option' => ['enum', 'Green', UnknownAttributeOptionException::class],
            'unknown type' => ['date', 'whatever', UnknownAttributeTypeException::class],
        ];
    }

    #[Test]
    public function it_requires_every_required_attribute(): void
    {
        $this->expectException(RequiredAttributeMissingException::class);

        $this->resolver()->resolve([$this->attribute('string', isRequired: true)], []);
    }

    #[Test]
    public function an_empty_optional_value_is_not_stored(): void
    {
        self::assertSame([], $this->resolver()->resolve([$this->attribute('string')], ['x' => null]));
    }

    #[Test]
    public function an_empty_required_value_is_missing(): void
    {
        $this->expectException(RequiredAttributeMissingException::class);

        $this->resolver()->resolve([$this->attribute('string', isRequired: true)], ['x' => null]);
    }

    #[Test]
    public function it_ignores_codes_the_category_does_not_have(): void
    {
        self::assertSame([], $this->resolver()->resolve([], ['unknown' => 'value']));
    }

    private function resolver(): AttributeValueResolver
    {
        return new AttributeValueResolver([
            new TextValueValidator,
            new NumberValueValidator,
            new BooleanValueValidator,
            new OptionValueValidator,
        ]);
    }

    private function attribute(string $type, bool $isRequired = false): CategoryAttributeResponseDto
    {
        $options = [new AttributeOptionResponseDto(10, 'Red'), new AttributeOptionResponseDto(11, 'Blue')];

        return new CategoryAttributeResponseDto(1, 'x', 'X', $type, $options, $isRequired, 0);
    }
}
