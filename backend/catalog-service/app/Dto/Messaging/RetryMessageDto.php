<?php

declare(strict_types=1);

namespace App\Dto\Messaging;

final readonly class RetryMessageDto
{
    public function __construct(
        public EventEnvelopeDto $envelope,
        public string $event,
        public int $attempt,
    ) {}

    public function nextAttempt(): self
    {
        return new self($this->envelope, $this->event, $this->attempt + 1);
    }
}
