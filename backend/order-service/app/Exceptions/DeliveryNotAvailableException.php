<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\OrderStatus;

final class DeliveryNotAvailableException extends EntityConflictException
{
    public function __construct(OrderStatus $status)
    {
        parent::__construct("An order in status {$status->value} has no further delivery stage.");
    }
}
