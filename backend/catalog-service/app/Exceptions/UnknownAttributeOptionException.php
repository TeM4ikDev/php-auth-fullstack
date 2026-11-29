<?php

declare(strict_types=1);

namespace App\Exceptions;

final class UnknownAttributeOptionException extends BusinessRuleException
{
    public function __construct(string $value, string $code)
    {
        parent::__construct(sprintf('"%s" is not a valid option for attribute "%s".', $value, $code));
    }
}
