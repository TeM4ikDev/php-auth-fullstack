<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class TokenRevokedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('This token has been revoked.');
    }
}
