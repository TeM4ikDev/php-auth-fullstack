<?php

declare(strict_types=1);

namespace App\Dto\Ingest;

use DateTimeImmutable;

final readonly class SearchQueryDto
{
    public function __construct(
        public string $eventId,
        public string $query,
        public int $storeId,
        public bool $filtered,
        public int $results,
        public DateTimeImmutable $occurredAt,
    ) {}
}
