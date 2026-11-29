<?php

declare(strict_types=1);

namespace App\Dto\Attribute;

use App\Models\Attribute;
use App\Models\AttributeOption;
use Illuminate\Database\Eloquent\Model;

final class AttributeResponseDto
{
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
                ? $attribute->options->map(static function (Model $option): AttributeOptionResponseDto {
                    assert($option instanceof AttributeOption);

                    return AttributeOptionResponseDto::fromModel($option);
                })->all()
                : [],
        );
    }
}
