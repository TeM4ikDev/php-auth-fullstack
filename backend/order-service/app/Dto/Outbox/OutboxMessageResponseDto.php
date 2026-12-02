<?php

declare(strict_types=1);

namespace App\Dto\Outbox;

use App\Models\OutboxEvent;

final readonly class OutboxMessageResponseDto
{
    public function __construct(
        public int $id,
        public string $eventId,
        public string $routingKey,
        public string $occurredAt,
        public array $payload,
        public int $attempts = 0,
    ) {}

    public static function fromModel(OutboxEvent $event): self
    {
        return new self(
            $event->id,
            $event->event_id,
            $event->routing_key,
            (string) $event->occurred_at,
            $event->payload,
            $event->attempts,
        );
    }
}
