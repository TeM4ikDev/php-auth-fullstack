<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class InvalidVerificationTokenException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Invalid or already used verification token.');
    }
}
