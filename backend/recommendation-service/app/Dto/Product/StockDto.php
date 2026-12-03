<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class StockDto
{
    public function __construct(
        public int $productId,
        public int $storeId,
        public int $available,
        public int $version,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->integer('productId'),
            $envelope->integer('storeId'),
            $envelope->integer('available'),
            $envelope->sequence(),
        );
    }
}
