<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class RunningOutResponseDto
{
    public function __construct(
        public int $productId,
        public string $name,
        public int $available,
        public int $soldLastDays,
        public float $daysLeft,
    ) {}
}
