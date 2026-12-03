<?php

declare(strict_types=1);

namespace App\Exceptions;

final class AdminOnlyException extends AccessDeniedException
{
    public function __construct()
    {
        parent::__construct('This action is available to administrators only.');
    }
}
