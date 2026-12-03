<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class TopQueriesDto
{
    public function __construct(
        public ReportPeriodDto $period,
        public int $limit,
        public bool $onlyWithoutResults,
    ) {}
}
