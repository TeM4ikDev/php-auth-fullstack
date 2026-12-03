<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class QueryStatDto
{
    public function __construct(
        public string $query,
        public int $searches,
        public float $averageResults,
    ) {}
}
