<?php

declare(strict_types=1);

namespace App\Application\Dto;

final class CategoryDto
{
    /** @param list<CategoryDto> $children */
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

    /** @param list<CategoryDto> $children */
    public static function fromRow(array $row, array $children = []): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['store_id'],
            $row['parent_id'] !== null ? (int) $row['parent_id'] : null,
            (string) $row['name'],
            (string) $row['slug'],
            (int) $row['position'],
            $children,
        );
    }

    /** @param list<CategoryDto> $children */
    public function withChildren(array $children): self
    {
        return new self($this->id, $this->storeId, $this->parentId, $this->name, $this->slug, $this->position, $children);
    }
}
