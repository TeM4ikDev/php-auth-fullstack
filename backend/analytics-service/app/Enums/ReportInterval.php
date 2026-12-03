<?php

declare(strict_types=1);

namespace App\Enums;

enum ReportInterval: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
}
