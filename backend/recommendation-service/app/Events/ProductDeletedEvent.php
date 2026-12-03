<?php

declare(strict_types=1);

namespace App\Events;

final readonly class ProductDeletedEvent
{
    public function __construct(
        public string $eventId,
        public int $productId,
        public int $version,
    ) {}
}
