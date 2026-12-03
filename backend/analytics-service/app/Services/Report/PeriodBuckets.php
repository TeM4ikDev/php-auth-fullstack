<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Dto\Report\ReportPeriodDto;
use App\Enums\ReportInterval;
use App\Exceptions\InvalidReportPeriodException;
use App\Exceptions\ReportPeriodTooLongException;
use DateTimeImmutable;

final class PeriodBuckets
{
    private const MAX_BUCKETS = 750;

    private const KEY_FORMAT = 'Y-m-d';

    public function keys(ReportPeriodDto $period): array
    {
        if ($period->from > $period->to) {
            throw new InvalidReportPeriodException;
        }

        $keys = [];

        for ($start = $this->align($period); $start <= $period->to; $start = $this->next($start, $period->interval)) {
            if (count($keys) === self::MAX_BUCKETS) {
                throw new ReportPeriodTooLongException;
            }

            $keys[] = $start->format(self::KEY_FORMAT);
        }

        return $keys;
    }

    private function align(ReportPeriodDto $period): DateTimeImmutable
    {
        return match ($period->interval) {
            ReportInterval::Day => $period->from,
            ReportInterval::Week => $period->from->modify('monday this week'),
            ReportInterval::Month => $period->from->modify('first day of this month'),
        };
    }

    private function next(DateTimeImmutable $start, ReportInterval $interval): DateTimeImmutable
    {
        return $start->modify(match ($interval) {
            ReportInterval::Day => '+1 day',
            ReportInterval::Week => '+1 week',
            ReportInterval::Month => '+1 month',
        });
    }
}
