<?php

declare(strict_types=1);

namespace App\Exceptions;

final class MixedStoresException extends BusinessRuleException
{
    public function __construct()
    {
        parent::__construct('All products of an order must belong to one store.');
    }
}
