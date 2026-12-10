<?php

declare(strict_types=1);

namespace App\Dto\Catalog;

final readonly class CategoryDto
{
    public function __construct(
        public int $categoryId,
        public int $storeId,
        public ?int $parentId,
        public string $name,
        public bool $deleted,
        public int $version,
    ) {}
}
