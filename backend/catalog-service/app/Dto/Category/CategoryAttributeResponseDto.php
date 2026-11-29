<?php

declare(strict_types=1);

namespace App\Dto\Category;

final class CategoryAttributeResponseDto
{
    public function __construct(
        public readonly int $attributeId,
        public readonly string $code,
        public readonly string $name,
        public readonly string $type,
        public readonly array $options,
        public readonly bool $isRequired,
        public readonly int $position,
    ) {
    }
}
