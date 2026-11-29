<?php

declare(strict_types=1);

namespace App\Exceptions;

final class AttributeCodeTakenException extends EntityConflictException
{
    public function __construct(string $code)
    {
        parent::__construct(sprintf('Attribute code "%s" is already taken in this store.', $code));
    }
}
