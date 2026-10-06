<?php

declare(strict_types=1);

namespace App\Dto\Attribute;

use App\Models\Attribute;

final class AttributeResponseDto
{
    /** @param list<array{id: int, value: string}> $options только для type=enum */
    public function __construct(
        public readonly int $id,
        public readonly int $storeId,
        public readonly string $code,
        public readonly string $name,
        public readonly string $type,
        public readonly array $options = [],
    ) {
    }

    public static function fromModel(Attribute $attribute): self
    {
        return new self(
            $attribute->id,
            $attribute->store_id,
            $attribute->code,
            $attribute->name,
            $attribute->type,
            $attribute->relationLoaded('options')
                ? $attribute->options->map(static fn (\App\Models\AttributeOption $option): array => [
                    'id' => $option->id,
                    'value' => $option->value,
                ])->all()
                : [],
        );
    }
}
