<?php

declare(strict_types=1);

namespace App\Exceptions;

final class UnknownAttributeTypeException extends BusinessRuleException
{
    public function __construct(string $type)
    {
        parent::__construct(sprintf('Unknown attribute type "%s".', $type));
    }
}
