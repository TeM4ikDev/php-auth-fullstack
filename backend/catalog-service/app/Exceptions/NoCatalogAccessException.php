<?php

declare(strict_types=1);

namespace App\Exceptions;

final class NoCatalogAccessException extends AccessDeniedException
{
    public function __construct()
    {
        parent::__construct('This account has no catalog admin access.');
    }
}
