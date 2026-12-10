<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class OrderCreatedEvent
{
    public function __construct(
        public string $eventId,
        public string $orderId,
        public int $storeId,
        public array $items,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        return new self(
            $envelope->eventId,
            (string) $envelope->payload['orderId'],
            (int) $envelope->payload['storeId'],
            array_map(
                static fn (array $item): array => ['productId' => (int) $item['productId'], 'quantity' => (int) $item['quantity']],
                (array) $envelope->payload['items'],
            ),
        );
    }
}
