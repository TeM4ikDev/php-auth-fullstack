<?php

declare(strict_types=1);

namespace App\Dto\Report;

use App\Enums\ReportInterval;
use DateTimeImmutable;

final readonly class ReportPeriodDto
{
    public function __construct(
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
        public ReportInterval $interval,
    ) {}

    public function until(): DateTimeImmutable
    {
        return $this->to->modify('+1 day');
    }
}
