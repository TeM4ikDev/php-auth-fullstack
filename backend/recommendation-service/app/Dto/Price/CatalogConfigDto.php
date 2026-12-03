<?php

declare(strict_types=1);

namespace App\Dto\Price;

final readonly class CatalogConfigDto
{
    public function __construct(
        public string $url,
        public int $timeoutSeconds,
        public int $attempts,
        public int $retryDelayMs,
    ) {}
}
