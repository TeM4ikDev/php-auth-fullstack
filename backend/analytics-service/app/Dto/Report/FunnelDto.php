<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class FunnelDto
{
    public function __construct(
        public int $created,
        public int $paid,
        public int $completed,
        public int $cancelled,
        public int $paymentFailed,
        public int $refunded = 0,
    ) {}
}
