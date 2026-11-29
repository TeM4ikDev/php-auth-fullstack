<?php

declare(strict_types=1);

namespace App\Dto\Messaging;

use App\Dto\Outbox\OutboxMessageResponseDto;

final readonly class EventEnvelopeDto
{
    private const CURRENT_VERSION = 1;

    public function __construct(
        public string $eventId,
        public string $type,
        public string $occurredAt,
        public int $version,
        public array $payload,
    ) {}

    public static function fromOutboxMessage(OutboxMessageResponseDto $message): self
    {
        return new self(
            $message->eventId,
            $message->routingKey,
            $message->occurredAt,
            self::CURRENT_VERSION,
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
            (int) ($data['version'] ?? self::CURRENT_VERSION),
            (array) ($data['payload'] ?? []),
        );
    }

    public function hasSupportedVersion(): bool
    {
        return $this->version === self::CURRENT_VERSION;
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
