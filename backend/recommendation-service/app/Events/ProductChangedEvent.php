<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Product\ProductDocumentDto;
use App\Enums\EventType;

final readonly class ProductChangedEvent
{
    public function __construct(
        public string $eventId,
        public EventType $type,
        public ProductDocumentDto $product,
    ) {}
}
