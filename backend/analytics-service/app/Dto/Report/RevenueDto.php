<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class RevenueDto
{
    public function __construct(
        public string $period,
        public string $currency,
        public int $orders,
        public int $totalMinor,
        public int $refundedOrders = 0,
        public int $refundedMinor = 0,
    ) {}
}
