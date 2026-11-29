<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InsufficientPermissionsException extends AccessDeniedException
{
    public function __construct()
    {
        parent::__construct('Insufficient permissions.');
    }
}
