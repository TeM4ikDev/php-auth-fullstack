<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class SelfBanException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('You cannot ban yourself.');
    }
}
