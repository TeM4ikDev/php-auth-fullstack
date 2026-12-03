<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidReportPeriodException extends BusinessRuleException
{
    public function __construct()
    {
        parent::__construct('The start of the period must not be later than its end.');
    }
}
