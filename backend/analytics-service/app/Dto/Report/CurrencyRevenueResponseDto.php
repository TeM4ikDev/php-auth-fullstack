<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class CurrencyRevenueResponseDto
{
    public function __construct(
        public string $currency,
        public int $paidOrders,
        public int $totalMinor,
        public int $averageMinor,
        public int $refundedOrders,
        public int $refundedMinor,
        public int $netMinor,
    ) {}
}
