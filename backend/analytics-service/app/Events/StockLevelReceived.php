<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use DateTimeInterface;

final readonly class StockLevelReceived
{
    public function __construct(
        public int $productId,
        public int $available,
        public string $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->integer('productId'),
            max(0, $envelope->integer('available')),
            $envelope->moment()->format(DateTimeInterface::RFC3339_EXTENDED),
        );
    }
}
