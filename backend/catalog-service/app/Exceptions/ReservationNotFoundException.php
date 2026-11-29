<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ReservationNotFoundException extends EntityNotFoundException
{
    public function __construct(string $orderId)
    {
        parent::__construct("Order \"{$orderId}\" has no active reservation to commit.");
    }
}
