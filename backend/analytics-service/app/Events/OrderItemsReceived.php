<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Exceptions\InvalidEventPayloadException;
use DateTimeInterface;

final readonly class OrderItemsReceived
{
    public function __construct(
        public string $eventId,
        public string $orderId,
        public string $currency,
        public string $occurredAt,
        public array $items,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        $items = [];

        foreach ((array) ($envelope->payload['items'] ?? []) as $item) {
            if (! isset($item['productId'], $item['quantity'], $item['priceMinor'])) {
                throw new InvalidEventPayloadException('items');
            }

            $items[] = [
                'productId' => (int) $item['productId'],
                'name' => (string) ($item['name'] ?? ''),
                'quantity' => (int) $item['quantity'],
                'priceMinor' => (int) $item['priceMinor'],
            ];
        }

        return new self(
            $envelope->requiredEventId(),
            $envelope->text('orderId'),
            $envelope->text('currency'),
            $envelope->moment()->format(DateTimeInterface::RFC3339_EXTENDED),
            $items,
        );
    }
}
