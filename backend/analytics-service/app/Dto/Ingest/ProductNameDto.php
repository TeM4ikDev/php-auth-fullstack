<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use App\Dto\Messaging\EventEnvelopeDto;
use DateTimeImmutable;

final readonly class ProductNameDto
{
    public function __construct(
        public int $productId,
        public string $name,
        public bool $removed,
        public DateTimeImmutable $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope, bool $deleted): self
    {
        return new self(
            $envelope->integer('id'),
            $deleted ? '' : $envelope->text('name'),
            $deleted || ($envelope->payload['status'] ?? 'active') !== 'active',
            $envelope->moment(),
        );
    }
}
