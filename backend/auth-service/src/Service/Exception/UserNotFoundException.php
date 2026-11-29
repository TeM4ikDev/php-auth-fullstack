<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class UserNotFoundException extends RuntimeException
{
    public function __construct(int $id)
    {
        parent::__construct(sprintf('User [%d] not found.', $id));
    }
}
