<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Outbox\OutboxMessageResponseDto;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use Illuminate\Support\Str;

final class OutboxRepository implements OutboxRepositoryInterface
{
    public function record(OutboxEventDto $event): void
    {
        OutboxEvent::create([
            'event_id' => (string) Str::uuid(),
            'routing_key' => $event->type->value,
            'payload' => $event->payload,
        ]);
    }

    public function lockUnpublished(int $limit): array
    {
        return OutboxEvent::query()
            ->whereNull('published_at')
            ->orderBy('id')
            ->limit($limit)
            ->lockForUpdate()
            ->get()
            ->map(OutboxMessageResponseDto::fromModel(...))
            ->all();
    }

    public function markPublished(int $id): void
    {
        OutboxEvent::query()->whereKey($id)->update(['published_at' => now()]);
    }

    public function markFailed(int $id, string $error): void
    {
        OutboxEvent::query()->whereKey($id)->increment('attempts', 1, ['last_error' => $error]);
    }
}
