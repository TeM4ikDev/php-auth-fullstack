<?php

declare(strict_types=1);

namespace App\Dto\Price;

final readonly class PriceTrendResponseDto
{
    public function __construct(
        public int $days,
        public int $startPriceMinor,
        public int $currentPriceMinor,
        public int $minPriceMinor,
        public int $maxPriceMinor,
        public ?float $changePercent,
        public int $changes,
        public ?string $lastChangedAt,
        public string $until,
        public array $points,
    ) {}
}
