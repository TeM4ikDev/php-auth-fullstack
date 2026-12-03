<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class InvalidEventPayloadException extends RuntimeException
{
    public function __construct(string $field)
    {
        parent::__construct("The event has no usable \"{$field}\".");
    }
}
