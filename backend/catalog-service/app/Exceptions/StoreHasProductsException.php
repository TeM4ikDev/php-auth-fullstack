<?php

declare(strict_types=1);

namespace App\Exceptions;

final class StoreHasProductsException extends EntityConflictException
{
    public function __construct()
    {
        parent::__construct('Store still has products and cannot be deleted.');
    }
}
