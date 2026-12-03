<?php

declare(strict_types=1);

namespace App\Exceptions;

final class StoreUnavailableException extends EntityNotFoundException
{
    public function __construct()
    {
        parent::__construct('Store not found.');
    }
}
