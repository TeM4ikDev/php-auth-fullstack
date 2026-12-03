<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\UserPointResponseDto;
use App\Dto\Report\UserReportResponseDto;
use App\Repositories\Interfaces\RegistrationRepositoryInterface;

final class UserReportService
{
    public function __construct(
        private readonly RegistrationRepositoryInterface $registrations,
        private readonly PeriodBuckets $buckets,
    ) {}

    public function execute(ReportPeriodDto $period): UserReportResponseDto
    {
        $keys = $this->buckets->keys($period);
        $counts = array_column($this->registrations->countByPeriod($period), 'count', 'period');
        $total = $this->registrations->countBefore($period->from);
        $registered = 0;
        $series = [];

        foreach ($keys as $key) {
            $count = (int) ($counts[$key] ?? 0);
            $registered += $count;
            $total += $count;
            $series[] = new UserPointResponseDto($key, $count, $total);
        }

        return new UserReportResponseDto($period, $registered, $total, $series);
    }
}
