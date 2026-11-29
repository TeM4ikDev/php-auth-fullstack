<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class WrongCurrentPasswordException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Current password is incorrect.');
    }
}
