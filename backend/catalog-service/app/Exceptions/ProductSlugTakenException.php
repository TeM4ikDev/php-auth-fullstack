<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ProductSlugTakenException extends EntityConflictException
{
    public function __construct(string $slug)
    {
        parent::__construct(sprintf('Product slug "%s" is already taken in this store.', $slug));
    }
}
