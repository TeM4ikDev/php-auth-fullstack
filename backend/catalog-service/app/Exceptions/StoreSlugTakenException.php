<?php

declare(strict_types=1);

namespace App\Exceptions;

final class StoreSlugTakenException extends EntityConflictException
{
    public function __construct(string $slug)
    {
        parent::__construct(sprintf('Store slug "%s" is already taken.', $slug));
    }
}
