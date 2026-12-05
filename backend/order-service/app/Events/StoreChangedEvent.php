<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Store\StoreSnapshotDto;
use DateTimeImmutable;

final readonly class StoreChangedEvent
{
    public function __construct(
        public string $eventId,
        public StoreSnapshotDto $store,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self($envelope->eventId, new StoreSnapshotDto(
            (int) $envelope->payload['id'],
            (string) $envelope->payload['status'],
            new DateTimeImmutable($envelope->occurredAt),
        ));
    }
}
