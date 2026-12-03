<?php

declare(strict_types=1);

namespace App\Exceptions;

final class EmbeddingUnavailableException extends ServiceUnavailableException
{
    public function __construct(string $reason)
    {
        parent::__construct("The embedding model did not answer: {$reason}");
    }
}
