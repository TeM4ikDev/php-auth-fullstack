<?php

declare(strict_types=1);

namespace App\Dto\Messaging;

use App\Exceptions\InvalidEventPayloadException;
use DateTimeImmutable;
use DateTimeZone;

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

    public static function fromWireBody(string $body): self
    {
        $data = (array) json_decode($body, true, flags: JSON_THROW_ON_ERROR);

        foreach (self::REQUIRED_STRINGS as $field) {
            if (! is_string($data[$field] ?? null) || $data[$field] === '') {
                throw new InvalidEventPayloadException($field);
            }
        }

        if (strtotime($data['occurredAt']) === false) {
            throw new InvalidEventPayloadException('occurredAt');
        }

        if (! is_int($data['version'] ?? null)) {
            throw new InvalidEventPayloadException('version');
        }

        if (! is_array($data['payload'] ?? null)) {
            throw new InvalidEventPayloadException('payload');
        }

        return new self($data['eventId'], $data['type'], $data['occurredAt'], $data['version'], $data['payload']);
    }

    public function hasSupportedVersion(): bool
    {
        return $this->version === self::CURRENT_VERSION;
    }

    public function requiredEventId(): string
    {
        return $this->eventId === '' ? throw new InvalidEventPayloadException('eventId') : $this->eventId;
    }

    public function moment(): DateTimeImmutable
    {
        if ($this->occurredAt === '') {
            throw new InvalidEventPayloadException('occurredAt');
        }

        $utc = new DateTimeZone('UTC');

        return (new DateTimeImmutable($this->occurredAt, $utc))->setTimezone($utc);
    }

    public function sequence(): int
    {
        return (int) $this->moment()->format('Uu');
    }

    public function integer(string $field): int
    {
        $value = $this->payload[$field] ?? null;

        return is_numeric($value) ? (int) $value : throw new InvalidEventPayloadException($field);
    }

    public function text(string $field): string
    {
        $value = $this->payload[$field] ?? null;

        return is_string($value) ? $value : throw new InvalidEventPayloadException($field);
    }

    public function isFilled(string $field): bool
    {
        return ! in_array($this->payload[$field] ?? null, [null, [], ''], true);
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
