<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class StoreChangedEvent
{
    public function __construct(
        public string $eventId,
        public int $storeId,
        public string $status,
        public string $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->eventId,
            (int) $envelope->payload['id'],
            (string) $envelope->payload['status'],
            $envelope->occurredAt,
        );
    }
}
