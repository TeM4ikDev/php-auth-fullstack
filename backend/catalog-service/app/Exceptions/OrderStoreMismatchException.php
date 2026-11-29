<?php

declare(strict_types=1);

namespace App\Exceptions;

final class OrderStoreMismatchException extends BusinessRuleException
{
    public function __construct()
    {
        parent::__construct('Order contains products from a different store.');
    }
}
