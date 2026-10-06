<?php

declare(strict_types=1);

namespace App\Dto\Category;

use App\Models\Category;

final class CategoryResponseDto
{
    /** @param list<CategoryResponseDto> $children */
    public function __construct(
        public readonly int $id,
        public readonly int $storeId,
        public readonly ?int $parentId,
        public readonly string $name,
        public readonly string $slug,
        public readonly int $position,
        public readonly array $children = [],
    ) {
    }

    /** @param list<CategoryResponseDto> $children */
    public static function fromModel(Category $category, array $children = []): self
    {
        return new self(
            $category->id,
            $category->store_id,
            $category->parent_id,
            $category->name,
            $category->slug,
            $category->position,
            $children,
        );
    }
}
