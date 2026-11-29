<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class OwnRoleChangeException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('You cannot change your own role.');
    }
}
