<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidAttributeValueException extends BusinessRuleException
{
    public function __construct(string $code, string $expected)
    {
        parent::__construct(sprintf('Attribute "%s" expects %s.', $code, $expected));
    }
}
