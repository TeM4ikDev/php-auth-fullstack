<?php

declare(strict_types=1);

namespace App\Dto\Chat;

final readonly class ChatFiltersDto
{
    public function __construct(
        public ?int $minPriceMinor,
        public ?int $maxPriceMinor,
        public bool $inStockOnly,
    ) {}
}
