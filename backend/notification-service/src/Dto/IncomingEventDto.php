<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class IncomingEventDto
{
    public function __construct(
        public string $type,
        public EventPayloadDto $payload,
        public int $attempt = 1,
        public ?string $notificationId = null,
        public ?string $eventId = null,
    ) {}
}
