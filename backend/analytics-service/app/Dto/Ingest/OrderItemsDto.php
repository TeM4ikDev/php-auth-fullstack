<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use DateTimeImmutable;

final readonly class OrderItemsDto
{
    public function __construct(
        public string $eventId,
        public string $orderId,
        public string $currency,
        public DateTimeImmutable $occurredAt,
        public array $lines,
    ) {}
}
