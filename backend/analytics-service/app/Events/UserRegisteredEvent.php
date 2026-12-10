<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use DateTimeInterface;

final readonly class UserRegisteredEvent
{
    public function __construct(
        public string $eventId,
        public int $userId,
        public string $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->requiredEventId(),
            $envelope->integer('id'),
            $envelope->moment()->format(DateTimeInterface::RFC3339_EXTENDED),
        );
    }
}
