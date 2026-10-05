<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

/**
 * Конверт на проводе: {eventId, type, occurredAt, version, payload}. OutboxWriter (этап 5) хранит
 * event_id/routing_key/occurred_at как обычные колонки — конверт собирается здесь, непосредственно
 * перед отправкой в AMQP, и разбирается здесь же при получении.
 */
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
