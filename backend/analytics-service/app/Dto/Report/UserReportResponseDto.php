<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class UserReportResponseDto
{
    public function __construct(
        public ReportPeriodDto $period,
        public int $registrations,
        public int $usersTotal,
        public array $series,
    ) {}
}
