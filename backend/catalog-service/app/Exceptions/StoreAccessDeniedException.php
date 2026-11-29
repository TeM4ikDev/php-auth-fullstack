<?php

declare(strict_types=1);

namespace App\Exceptions;

final class StoreAccessDeniedException extends AccessDeniedException
{
    public function __construct()
    {
        parent::__construct('You do not have access to this store.');
    }
}
