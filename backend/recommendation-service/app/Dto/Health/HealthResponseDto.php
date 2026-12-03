<?php

declare(strict_types=1);

namespace App\Dto\Health;

final readonly class HealthResponseDto
{
    public function __construct(
        public bool $embeddings,
        public int $indexedProducts,
        public int $pendingProducts,
    ) {}
}
