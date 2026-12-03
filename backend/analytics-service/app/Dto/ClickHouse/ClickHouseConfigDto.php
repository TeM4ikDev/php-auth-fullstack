<?php

declare(strict_types=1);

namespace App\Dto\ClickHouse;

final readonly class ClickHouseConfigDto
{
    public function __construct(
        public string $url,
        public string $database,
        public string $user,
        public string $password,
        public int $timeoutSeconds,
    ) {}
}
