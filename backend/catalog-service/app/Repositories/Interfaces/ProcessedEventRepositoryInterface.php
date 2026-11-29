<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Enums\EventType;

interface ProcessedEventRepositoryInterface
{
    public function markProcessedIfNew(string $eventId, EventType $type): bool;
}
