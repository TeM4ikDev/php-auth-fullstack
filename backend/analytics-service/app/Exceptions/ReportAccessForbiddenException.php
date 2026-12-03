<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ReportAccessForbiddenException extends AccessDeniedException
{
    public function __construct()
    {
        parent::__construct('Reports are available to analysts and administrators only.');
    }
}
