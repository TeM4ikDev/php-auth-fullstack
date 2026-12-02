<?php

declare(strict_types=1);

namespace App\Exceptions;

final class OrderNotFoundException extends EntityNotFoundException
{
    public function __construct()
    {
        parent::__construct('Order not found.');
    }
}
