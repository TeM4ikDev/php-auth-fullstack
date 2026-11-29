<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class NotificationNotFoundException extends RuntimeException
{
    public function __construct(string $id)
    {
        parent::__construct(sprintf('Notification [%s] not found.', $id));
    }
}
