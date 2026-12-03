<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class SearchReportResponseDto
{
    public function __construct(
        public ReportPeriodDto $period,
        public int $searches,
        public int $withoutResults,
        public ?float $withoutResultsShare,
        public array $series,
        public array $topQueries,
        public array $queriesWithoutResults,
    ) {}
}
