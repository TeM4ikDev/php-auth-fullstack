<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Dto\Outbox\OutboxMessageResponseDto;

final class EventEnvelope
{
    public function __construct(
        public readonly string $eventId,
        public readonly string $type,
        public readonly string $occurredAt,
        public readonly int $version,
        public readonly array $payload,
    ) {
    }

    public static function fromOutboxMessage(OutboxMessageResponseDto $message): self
    {
        return new self(
            $message->eventId,
            $message->routingKey,
            $message->occurredAt,
            1,
            $message->payload,
        );
    }

    public static function fromWireBody(string $body): self
    {
        $data = (array) json_decode($body, true, flags: JSON_THROW_ON_ERROR);

        return new self(
            (string) ($data['eventId'] ?? ''),
            (string) ($data['type'] ?? ''),
            (string) ($data['occurredAt'] ?? ''),
            (int) ($data['version'] ?? 1),
            (array) ($data['payload'] ?? []),
        );
    }

    public function toArray(): array
    {
        return [
            'eventId' => $this->eventId,
            'type' => $this->type,
            'occurredAt' => $this->occurredAt,
            'version' => $this->version,
            'payload' => $this->payload,
        ];
    }
}
