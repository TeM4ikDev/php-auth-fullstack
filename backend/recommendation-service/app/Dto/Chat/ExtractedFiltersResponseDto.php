<?php

declare(strict_types=1);

namespace App\Dto\Chat;

final readonly class ExtractedFiltersResponseDto
{
    public function __construct(
        public ?string $searchQuery,
        public ?int $minPriceMinor,
        public ?int $maxPriceMinor,
        public bool $inStockOnly,
    ) {}
}
