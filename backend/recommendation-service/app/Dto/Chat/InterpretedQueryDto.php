<?php

declare(strict_types=1);

namespace App\Dto\Chat;

final readonly class InterpretedQueryDto
{
    public function __construct(
        public bool $isProductRequest,
        public string $searchQuery,
        public ?int $minPriceMinor,
        public ?int $maxPriceMinor,
        public ?string $reply,
        public bool $degraded,
        public ?int $priceHistoryDays = null,
        public bool $aboutShownProducts = false,
    ) {}
}
