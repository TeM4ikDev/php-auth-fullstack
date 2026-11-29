<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class RateLimitResultDto
{
    public function __construct(
        public bool $allowed,
        public int $remaining,
        public int $retryAfterSeconds,
    ) {}
}
