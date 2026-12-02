<?php

declare(strict_types=1);

namespace App\Services\Stock;

final readonly class ReservationConfig
{
    public function __construct(public int $ttlMinutes) {}
}
