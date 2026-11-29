<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class StockReleaseRequestedEvent
{
    private const DEFAULT_REASON = 'order_cancelled';

    public function __construct(
        public string $eventId,
        public string $orderId,
        public string $reason,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->eventId,
            (string) $envelope->payload['orderId'],
            (string) ($envelope->payload['reason'] ?? self::DEFAULT_REASON),
        );
    }
}
