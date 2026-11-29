<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class EmailNotVerifiedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Please verify your email before logging in.');
    }
}
