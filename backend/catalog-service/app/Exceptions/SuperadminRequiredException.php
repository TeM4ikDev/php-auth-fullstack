<?php

declare(strict_types=1);

namespace App\Exceptions;

final class SuperadminRequiredException extends AccessDeniedException
{
    public function __construct()
    {
        parent::__construct('Only a superadmin can delete stores.');
    }
}
