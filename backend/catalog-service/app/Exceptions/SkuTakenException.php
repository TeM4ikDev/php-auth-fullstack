<?php

declare(strict_types=1);

namespace App\Exceptions;

final class SkuTakenException extends EntityConflictException
{
    public function __construct(string $sku)
    {
        parent::__construct(sprintf('SKU "%s" is already taken in this store.', $sku));
    }
}
