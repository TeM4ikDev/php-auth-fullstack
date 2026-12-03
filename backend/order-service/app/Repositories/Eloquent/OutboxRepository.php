<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Outbox\OutboxEventDto;
use App\Enums\EventType;
use App\Dto\Outbox\OutboxMessageResponseDto;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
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
            ->where(static fn (Builder $query) => $query->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('id')
            ->limit($limit)
            ->lockForUpdate()
            ->get()
            ->map(OutboxMessageResponseDto::fromModel(...))
            ->all();
    }

    public function getByTypes(array $types, int $afterId, int $limit): array
    {
        return OutboxEvent::query()
            ->whereIn('routing_key', array_map(static fn (EventType $type): string => $type->value, $types))
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(OutboxMessageResponseDto::fromModel(...))
            ->all();
    }

    public function markPublished(int $id): void
    {
        OutboxEvent::query()->whereKey($id)->update(['published_at' => now()]);
    }

    public function markFailed(int $id, string $error, DateTimeInterface $nextAttemptAt): void
    {
        OutboxEvent::query()->whereKey($id)->increment('attempts', 1, [
            'last_error' => $error,
            'next_attempt_at' => $nextAttemptAt,
        ]);
    }
}
