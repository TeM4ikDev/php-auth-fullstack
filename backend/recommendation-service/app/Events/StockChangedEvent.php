<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class StockChangedEvent
{
    public function __construct(
        public string $eventId,
        public int $productId,
        public int $storeId,
        public int $available,
        public int $version,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->requiredEventId(),
            $envelope->integer('productId'),
            $envelope->integer('storeId'),
            $envelope->integer('available'),
            $envelope->sequence(),
        );
    }
}
