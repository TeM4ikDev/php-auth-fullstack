<?php

declare(strict_types=1);

namespace App\Services\Config;

final readonly class OrderConfig
{
    public function __construct(
        public int $paymentMarginSeconds,
        public int $reservationTimeoutMinutes,
    ) {}
}
