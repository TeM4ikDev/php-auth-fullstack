<?php

declare(strict_types=1);

namespace App\Dto\Category;

final readonly class CategoryAncestorDto
{
    public function __construct(
        public int $ancestorId,
        public int $depth,
    ) {}
}
