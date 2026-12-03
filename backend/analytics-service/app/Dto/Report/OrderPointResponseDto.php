<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class OrderPointResponseDto
{
    public function __construct(
        public string $period,
        public int $created,
        public int $paid,
        public int $completed,
        public int $cancelled,
        public int $paymentFailed,
        public array $revenue,
    ) {}
}
