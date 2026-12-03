<?php

declare(strict_types=1);

namespace App\Dto\Outbox;

final readonly class RepublishResultDto
{
    public function __construct(
        public int $stores,
        public int $categories,
        public int $products,
    ) {}
}
