<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use DateTimeImmutable;

final readonly class UserRegistrationDto
{
    public function __construct(
        public string $eventId,
        public int $userId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
