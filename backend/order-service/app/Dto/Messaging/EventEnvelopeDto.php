<?php

declare(strict_types=1);

namespace App\Dto\Messaging;

use App\Dto\Outbox\OutboxMessageResponseDto;
use InvalidArgumentException;

final readonly class EventEnvelopeDto
{
    private const CURRENT_VERSION = 1;

    private const REQUIRED_STRINGS = ['eventId', 'type', 'occurredAt'];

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

        foreach (self::REQUIRED_STRINGS as $field) {
            if (! is_string($data[$field] ?? null) || $data[$field] === '') {
                throw self::unusable($field);
            }
        }

        if (strtotime($data['occurredAt']) === false) {
            throw self::unusable('occurredAt');
        }

        if (! is_int($data['version'] ?? null)) {
            throw self::unusable('version');
        }

        if (! is_array($data['payload'] ?? null)) {
            throw self::unusable('payload');
        }

        return new self($data['eventId'], $data['type'], $data['occurredAt'], $data['version'], $data['payload']);
    }

    private static function unusable(string $field): InvalidArgumentException
    {
        return new InvalidArgumentException("The event has no usable \"{$field}\".");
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
