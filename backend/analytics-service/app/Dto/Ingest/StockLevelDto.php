<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use App\Dto\Messaging\EventEnvelopeDto;
use DateTimeImmutable;

final readonly class StockLevelDto
{
    public function __construct(
        public int $productId,
        public int $available,
        public DateTimeImmutable $occurredAt,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self($envelope->integer('productId'), max(0, $envelope->integer('available')), $envelope->moment());
    }
}
