<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use App\Dto\Messaging\EventEnvelopeDto;
use DateTimeImmutable;

final readonly class UserRegistrationDto
{
    public function __construct(
        public string $eventId,
        public int $userId,
        public DateTimeImmutable $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self($envelope->requiredEventId(), $envelope->integer('id'), $envelope->moment());
    }
}
