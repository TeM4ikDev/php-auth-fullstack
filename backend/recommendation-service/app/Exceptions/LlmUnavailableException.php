<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class LlmUnavailableException extends RuntimeException
{
    public function __construct(string $reason)
    {
        parent::__construct("The language model did not answer: {$reason}");
    }
}
