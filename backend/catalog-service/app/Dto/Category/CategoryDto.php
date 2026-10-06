<?php

declare(strict_types=1);

namespace App\Dto\Category;

final readonly class CategoryDto
{
    public function __construct(
        public ?int $parentId = null,
        public ?string $name = null,
        public ?string $slug = null,
        public int $position = 0,
    ) {
    }
}
