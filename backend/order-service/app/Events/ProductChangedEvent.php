<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Product\ProductSnapshotDto;
use DateTimeImmutable;

final readonly class ProductChangedEvent
{
    public function __construct(
        public string $eventId,
        public ProductSnapshotDto $product,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self($envelope->eventId, new ProductSnapshotDto(
            (int) $envelope->payload['id'],
            (int) $envelope->payload['storeId'],
            (string) $envelope->payload['name'],
            (int) $envelope->payload['priceMinor'],
            (string) $envelope->payload['currency'],
            (string) $envelope->payload['status'],
            new DateTimeImmutable($envelope->occurredAt),
        ));
    }
}
