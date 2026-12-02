<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Enums\CloseReason;
use App\Enums\OrderStatus;

final readonly class CloseOrderDto
{
    public function __construct(
        public OrderResponseDto $order,
        public OrderStatus $status,
        public CloseReason $reason,
    ) {}
}
