<?php

declare(strict_types=1);

namespace App\Dto\Exception;

use InvalidArgumentException;

final class InvalidPayloadException extends InvalidArgumentException
{
    public function __construct(string $field)
    {
        parent::__construct(sprintf('Event payload field [%s] is missing or empty.', $field));
    }
}
