<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use DateTimeInterface;

final readonly class SearchPerformedEvent
{
    public function __construct(
        public string $eventId,
        public string $query,
        public int $storeId,
        public bool $filtered,
        public int $results,
        public string $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->requiredEventId(),
            $envelope->text('query'),
            $envelope->integer('storeId'),
            $envelope->isFilled('filters'),
            $envelope->integer('total'),
            $envelope->moment()->format(DateTimeInterface::RFC3339_EXTENDED),
        );
    }
}
