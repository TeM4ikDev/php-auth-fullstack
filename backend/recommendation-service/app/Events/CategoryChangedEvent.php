<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Catalog\CategoryDto;
use App\Enums\EventType;

final readonly class CategoryChangedEvent
{
    public function __construct(
        public string $eventId,
        public EventType $type,
        public CategoryDto $category,
    ) {}
}
