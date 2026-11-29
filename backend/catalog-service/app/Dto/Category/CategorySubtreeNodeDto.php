<?php

declare(strict_types=1);

namespace App\Dto\Category;

final readonly class CategorySubtreeNodeDto
{
    public function __construct(
        public int $descendantId,
        public int $depth,
    ) {}
}
