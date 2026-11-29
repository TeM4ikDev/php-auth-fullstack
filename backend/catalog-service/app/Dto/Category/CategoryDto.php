<?php

declare(strict_types=1);

namespace App\Dto\Category;

final readonly class CategoryDto
{
    public function __construct(
        public int $storeId,
        public ?int $parentId = null,
        public ?string $name = null,
        public ?string $slug = null,
        public int $position = 0,
        public bool $hasParent = true,
    ) {}

    public function withParent(?int $parentId): self
    {
        return new self(
            storeId: $this->storeId,
            parentId: $parentId,
            name: $this->name,
            slug: $this->slug,
            position: $this->position,
            hasParent: $this->hasParent,
        );
    }
}
