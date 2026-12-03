<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class SearchCountDto
{
    public function __construct(
        public string $period,
        public int $searches,
        public int $withoutResults,
    ) {}
}
