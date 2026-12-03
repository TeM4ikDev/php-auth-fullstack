<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class PeriodCountDto
{
    public function __construct(
        public string $period,
        public int $count,
    ) {}
}
