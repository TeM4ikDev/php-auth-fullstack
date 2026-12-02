<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use DateTimeImmutable;
use DateTimeZone;

final readonly class StockReservedEvent
{
    public function __construct(
        public string $eventId,
        public string $orderId,
        public DateTimeImmutable $expiresAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->eventId,
            (string) $envelope->payload['orderId'],
            new DateTimeImmutable((string) $envelope->payload['expiresAt'], new DateTimeZone('UTC')),
        );
    }
}
