<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Exceptions\InvalidEventPayloadException;
use DateTimeImmutable;

final readonly class OrderItemsDto
{
    public function __construct(
        public string $eventId,
        public string $orderId,
        public string $currency,
        public DateTimeImmutable $occurredAt,
        public array $lines,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        $lines = [];

        foreach ((array) ($envelope->payload['items'] ?? []) as $item) {
            if (! isset($item['productId'], $item['quantity'], $item['priceMinor'])) {
                throw new InvalidEventPayloadException('items');
            }

            $lines[] = new OrderLineDto(
                (int) $item['productId'],
                (string) ($item['name'] ?? ''),
                (int) $item['quantity'],
                (int) $item['priceMinor'],
            );
        }

        return new self(
            $envelope->requiredEventId(),
            $envelope->text('orderId'),
            $envelope->text('currency'),
            $envelope->moment(),
            $lines,
        );
    }
}
