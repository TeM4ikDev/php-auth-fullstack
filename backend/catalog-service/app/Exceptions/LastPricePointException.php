<?php

declare(strict_types=1);

namespace App\Exceptions;

final class LastPricePointException extends EntityConflictException
{
    public function __construct()
    {
        parent::__construct('A product must keep at least one price record.');
    }
}
