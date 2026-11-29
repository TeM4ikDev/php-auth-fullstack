<?php

declare(strict_types=1);

namespace App\Exceptions;

final class RevokedTokenException extends AuthenticationFailedException
{
    public function __construct()
    {
        parent::__construct('This token has been revoked.');
    }
}
