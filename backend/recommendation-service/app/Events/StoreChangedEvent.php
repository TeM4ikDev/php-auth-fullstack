<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Catalog\StoreDto;

final readonly class StoreChangedEvent
{
    public function __construct(
        public string $eventId,
        public StoreDto $store,
    ) {}
}
