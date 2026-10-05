<?php

declare(strict_types=1);

namespace App\Messaging;

/** Конверт на проводе: {eventId, type, occurredAt, version, payload} — тот же формат, что в catalog-service. */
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

    /** @param array<string, mixed> $row */
    public static function fromOutboxRow(array $row): self
    {
        return new self(
            (string) $row['event_id'],
            (string) $row['routing_key'],
            (string) $row['occurred_at'],
            1,
            (array) json_decode((string) $row['payload'], true, flags: JSON_THROW_ON_ERROR),
        );
    }

    /** @return array<string, mixed> */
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
