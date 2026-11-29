<?php

declare(strict_types=1);

namespace App\Dto\Category;

final readonly class AssignAttributeDto
{
    public function __construct(
        public int $storeId,
        public int $categoryId,
        public int $attributeId,
        public bool $isRequired,
        public int $position,
    ) {}
}
