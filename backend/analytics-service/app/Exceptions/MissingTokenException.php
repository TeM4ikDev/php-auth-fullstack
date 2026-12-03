<?php

declare(strict_types=1);

namespace App\Exceptions;

final class MissingTokenException extends AuthenticationFailedException
{
    public function __construct()
    {
        parent::__construct('Authentication required.');
    }
}
