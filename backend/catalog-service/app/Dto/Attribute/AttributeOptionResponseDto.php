<?php

declare(strict_types=1);

namespace App\Dto\Attribute;

use App\Models\AttributeOption;

final readonly class AttributeOptionResponseDto
{
    public function __construct(
        public int $id,
        public string $value,
    ) {}

    public static function fromModel(AttributeOption $option): self
    {
        return new self($option->id, $option->value);
    }
}
