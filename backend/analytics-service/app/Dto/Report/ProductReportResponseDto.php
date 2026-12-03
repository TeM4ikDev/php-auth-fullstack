<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class ProductReportResponseDto
{
    public function __construct(
        public ReportPeriodDto $period,
        public array $topProducts,
        public int $salesWindowDays,
        public array $runningOut,
    ) {}
}
