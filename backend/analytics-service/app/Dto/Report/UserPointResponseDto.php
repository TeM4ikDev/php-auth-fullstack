<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class UserPointResponseDto
{
    public function __construct(
        public string $period,
        public int $registrations,
        public int $usersTotal,
    ) {}
}
