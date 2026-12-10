<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use App\Enums\EventType;
use DateTimeImmutable;

final readonly class OrderEventDto
{
    public function __construct(
        public string $eventId,
        public EventType $type,
        public string $orderId,
        public int $userId,
        public int $totalMinor,
        public string $currency,
        public DateTimeImmutable $occurredAt,
    ) {}
}
