<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidOrderQuantityException extends BusinessRuleException
{
    public function __construct()
    {
        parent::__construct('Order item quantity must be a positive number.');
    }
}
