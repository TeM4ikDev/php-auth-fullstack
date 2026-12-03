<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ReportPeriodTooLongException extends BusinessRuleException
{
    public function __construct()
    {
        parent::__construct('The period is too long for this interval.');
    }
}
