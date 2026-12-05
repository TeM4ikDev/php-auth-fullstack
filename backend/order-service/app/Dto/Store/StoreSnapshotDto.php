<?php

declare(strict_types=1);

namespace App\Dto\Store;

use DateTimeImmutable;

final readonly class StoreSnapshotDto
{
    public function __construct(
        public int $storeId,
        public string $status,
        public DateTimeImmutable $occurredAt,
    ) {}
}
