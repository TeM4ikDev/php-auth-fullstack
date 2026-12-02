<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidTokenException extends AuthenticationFailedException
{
    public function __construct()
    {
        parent::__construct('Invalid or expired token.');
    }
}
