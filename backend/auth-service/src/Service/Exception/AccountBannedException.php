<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class AccountBannedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Your account has been banned.');
    }
}
