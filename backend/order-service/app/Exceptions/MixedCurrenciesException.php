<?php

declare(strict_types=1);

namespace App\Exceptions;

final class MixedCurrenciesException extends BusinessRuleException
{
    public function __construct()
    {
        parent::__construct('All products of an order must use one currency.');
    }
}
