<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Product\StockDto;

final readonly class StockChangedEvent
{
    public function __construct(
        public string $eventId,
        public StockDto $stock,
    ) {}
}
