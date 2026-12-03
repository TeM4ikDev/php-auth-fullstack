<?php

declare(strict_types=1);

namespace App\Services\Messaging;

final readonly class RetryConfig
{
    public function __construct(
        public int $maxAttempts,
        public array $delaysMs,
    ) {}
}
