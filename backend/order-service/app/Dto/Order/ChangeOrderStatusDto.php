<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Dto\Auth\ActorDto;
use App\Enums\OrderStatus;

final readonly class ChangeOrderStatusDto
{
    public function __construct(
        public ActorDto $actor,
        public string $orderId,
        public OrderStatus $status,
    ) {}
}
