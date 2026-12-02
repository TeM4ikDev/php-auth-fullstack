<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\OrderStatus;

final class InvalidStatusTransitionException extends EntityConflictException
{
    public function __construct(OrderStatus $from, OrderStatus $to)
    {
        parent::__construct("An order in status {$from->value} cannot become {$to->value}.");
    }
}
