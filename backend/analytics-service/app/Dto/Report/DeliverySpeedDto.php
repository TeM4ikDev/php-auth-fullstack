<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class DeliverySpeedDto
{
    public function __construct(
        public int $shippedOrders = 0,
        public ?float $hoursToShip = null,
        public int $deliveredOrders = 0,
        public ?float $hoursToDeliver = null,
    ) {}
}
