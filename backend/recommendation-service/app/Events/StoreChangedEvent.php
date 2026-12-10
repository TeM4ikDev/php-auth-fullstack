<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class StoreChangedEvent
{
    public function __construct(
        public string $eventId,
        public int $storeId,
        public string $status,
        public int $version,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->requiredEventId(),
            $envelope->integer('id'),
            $envelope->text('status'),
            $envelope->sequence(),
        );
    }
}
