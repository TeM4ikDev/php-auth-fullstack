<?php

declare(strict_types=1);

namespace App\Messaging;

final class RetryConfig
{
    public function __construct(
        public readonly int $maxAttempts,
        public readonly array $delaysMs,
    ) {
    }
}
