<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class ProductChangedEvent
{
    public function __construct(
        public string $eventId,
        public int $productId,
        public int $storeId,
        public string $name,
        public int $priceMinor,
        public string $currency,
        public string $status,
        public string $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->eventId,
            (int) $envelope->payload['id'],
            (int) $envelope->payload['storeId'],
            (string) $envelope->payload['name'],
            (int) $envelope->payload['priceMinor'],
            (string) $envelope->payload['currency'],
            (string) $envelope->payload['status'],
            $envelope->occurredAt,
        );
    }
}
