<?php

declare(strict_types=1);

namespace App\Exceptions;

final class RequiredAttributeMissingException extends BusinessRuleException
{
    public function __construct(string $code)
    {
        parent::__construct(sprintf('Attribute "%s" is required.', $code));
    }
}
