<?php

declare(strict_types=1);

namespace App\Exceptions;

final class StockBelowReservedException extends EntityConflictException
{
    public function __construct(int $reserved)
    {
        parent::__construct("Quantity cannot be lower than the reserved amount ({$reserved}).");
    }
}
