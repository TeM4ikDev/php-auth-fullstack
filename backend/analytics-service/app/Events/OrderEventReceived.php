<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Enums\EventType;
use DateTimeInterface;

final readonly class OrderEventReceived
{
    public function __construct(
        public string $eventId,
        public string $type,
        public string $orderId,
        public int $userId,
        public int $totalMinor,
        public string $currency,
        public string $occurredAt,
    ) {}

    public static function fromEnvelope(EventType $type, EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->requiredEventId(),
            $type->value,
            $envelope->text('orderId'),
            $envelope->integer('userId'),
            $envelope->integer('totalMinor'),
            $envelope->text('currency'),
            $envelope->moment()->format(DateTimeInterface::RFC3339_EXTENDED),
        );
    }
}
