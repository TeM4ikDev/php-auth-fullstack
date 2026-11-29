<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Dto\EventPayloadDto;
use App\Dto\IncomingEventDto;

final class IncomingMessageDecoder
{
    public function decode(string $body, array $headers, string $routingKey): IncomingEventDto
    {
        $data = json_decode($body, true);
        $data = is_array($data) ? $data : [];
        $isEnvelope = isset($data['eventId'], $data['type'], $data['payload']) && is_array($data['payload']);

        return new IncomingEventDto(
            type: $isEnvelope ? (string) $data['type'] : $this->header($headers, 'x-event') ?? $routingKey,
            payload: new EventPayloadDto($isEnvelope ? $data['payload'] : $data),
            attempt: (int) ($headers['x-attempt'] ?? 1),
            notificationId: $this->header($headers, 'x-notification-id'),
            eventId: $isEnvelope ? (string) $data['eventId'] : $this->header($headers, 'x-event-id'),
        );
    }

    private function header(array $headers, string $name): ?string
    {
        $value = (string) ($headers[$name] ?? '');

        return $value === '' ? null : $value;
    }
}
