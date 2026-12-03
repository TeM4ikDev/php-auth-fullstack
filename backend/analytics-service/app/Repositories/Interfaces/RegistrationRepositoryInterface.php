<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Ingest\UserRegistrationDto;
use App\Dto\Report\ReportPeriodDto;
use DateTimeImmutable;

interface RegistrationRepositoryInterface
{
    public function save(UserRegistrationDto $registration): void;

    public function countByPeriod(ReportPeriodDto $period): array;

    public function countBefore(DateTimeImmutable $moment): int;
}
