<?php

declare(strict_types=1);

namespace App\Exceptions;

final class StoreClosedException extends BusinessRuleException
{
    public function __construct()
    {
        parent::__construct('This store does not accept orders now.');
    }
}
