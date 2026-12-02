<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\StripeEvent;
use App\Repositories\Interfaces\StripeEventRepositoryInterface;

final class StripeEventRepository implements StripeEventRepositoryInterface
{
    public function isProcessed(string $eventId): bool
    {
        return StripeEvent::query()->whereKey($eventId)->exists();
    }

    public function markProcessed(string $eventId, string $type): void
    {
        StripeEvent::query()->insertOrIgnore(['event_id' => $eventId, 'type' => $type, 'processed_at' => now()]);
    }
}
