<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class NotReplayableException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Only failed notifications can be replayed.');
    }
}
