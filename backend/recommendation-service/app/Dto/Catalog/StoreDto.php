<?php

declare(strict_types=1);

namespace App\Dto\Catalog;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class StoreDto
{
    public function __construct(
        public int $storeId,
        public string $status,
        public int $version,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self($envelope->integer('id'), $envelope->text('status'), $envelope->sequence());
    }
}
