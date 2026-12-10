<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use DateTimeInterface;

final readonly class ProductNameReceived
{
    public function __construct(
        public int $productId,
        public string $name,
        public bool $removed,
        public string $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope, bool $deleted): self
    {
        return new self(
            $envelope->integer('id'),
            $deleted ? '' : $envelope->text('name'),
            $deleted || ($envelope->payload['status'] ?? 'active') !== 'active',
            $envelope->moment()->format(DateTimeInterface::RFC3339_EXTENDED),
        );
    }
}
