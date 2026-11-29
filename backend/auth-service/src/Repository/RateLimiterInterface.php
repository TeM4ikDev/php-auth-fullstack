<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\RateLimitResultDto;

interface RateLimiterInterface
{
    public function hit(string $key, int $limit, int $windowSeconds): RateLimitResultDto;
}
