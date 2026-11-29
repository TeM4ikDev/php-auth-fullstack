<?php

declare(strict_types=1);

namespace App\Dto\Category;

final readonly class ClosureRowDto
{
    public function __construct(
        public int $ancestorId,
        public int $descendantId,
        public int $depth,
    ) {}

    public function toArray(): array
    {
        return ['ancestor_id' => $this->ancestorId, 'descendant_id' => $this->descendantId, 'depth' => $this->depth];
    }
}
