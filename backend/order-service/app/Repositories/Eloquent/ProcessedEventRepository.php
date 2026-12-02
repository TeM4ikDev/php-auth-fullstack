<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\EventType;
use App\Models\ProcessedEvent;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;

final class ProcessedEventRepository implements ProcessedEventRepositoryInterface
{
    public function isProcessed(string $eventId): bool
    {
        return ProcessedEvent::query()->whereKey($eventId)->exists();
    }

    public function markProcessedIfNew(string $eventId, EventType $type): bool
    {
        $inserted = ProcessedEvent::query()->insertOrIgnore([
            'event_id' => $eventId,
            'routing_key' => $type->value,
            'processed_at' => now(),
        ]);

        return $inserted > 0;
    }
}
