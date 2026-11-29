<?php

declare(strict_types=1);

namespace App\Repository\Exception;

use RuntimeException;

final class EmailAlreadyTakenException extends RuntimeException
{
    public function __construct(string $email)
    {
        parent::__construct(sprintf('Email [%s] is already used.', $email));
    }
}
