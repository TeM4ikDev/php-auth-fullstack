<?php

declare(strict_types=1);

namespace App\Dto\Report;

use DateTimeImmutable;

final readonly class SalesWindowDto
{
    public function __construct(
        public DateTimeImmutable $since,
        public int $days,
        public int $limit,
    ) {}
}
