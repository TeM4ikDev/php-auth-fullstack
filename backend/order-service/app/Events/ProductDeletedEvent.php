<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use DateTimeImmutable;

final readonly class ProductDeletedEvent
{
    public function __construct(
        public string $eventId,
        public int $productId,
        public DateTimeImmutable $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self($envelope->eventId, (int) $envelope->payload['id'], new DateTimeImmutable($envelope->occurredAt));
    }
}
