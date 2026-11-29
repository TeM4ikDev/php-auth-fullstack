<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class RetryMessageDto
{
    public function __construct(
        public ?string $notificationId,
        public string $event,
        public array $payload,
        public int $failedAttempt,
        public ?string $eventId = null,
    ) {}

    public function nextAttempt(): self
    {
        return new self($this->notificationId, $this->event, $this->payload, $this->failedAttempt + 1, $this->eventId);
    }
}
