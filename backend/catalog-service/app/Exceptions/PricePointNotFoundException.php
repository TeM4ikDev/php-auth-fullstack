<?php

declare(strict_types=1);

namespace App\Exceptions;

final class PricePointNotFoundException extends EntityNotFoundException
{
    public function __construct()
    {
        parent::__construct('Price point not found.');
    }
}
