<?php

declare(strict_types=1);

namespace App\Exceptions;

final class OrderActionForbiddenException extends AccessDeniedException
{
    public function __construct()
    {
        parent::__construct('You are not allowed to do this.');
    }
}
