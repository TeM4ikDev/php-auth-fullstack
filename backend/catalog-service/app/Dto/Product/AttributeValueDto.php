<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class AttributeValueDto
{
    public function __construct(
        public int $attributeId,
        public ?string $valueString = null,
        public ?float $valueNumber = null,
        public ?bool $valueBool = null,
        public ?int $optionId = null,
    ) {}

    public function toArray(): array
    {
        return [
            'attribute_id' => $this->attributeId,
            'value_string' => $this->valueString,
            'value_number' => $this->valueNumber,
            'value_bool' => $this->valueBool,
            'option_id' => $this->optionId,
        ];
    }
}
