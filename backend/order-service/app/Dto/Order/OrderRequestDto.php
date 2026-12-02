<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Dto\Auth\ActorDto;

final readonly class OrderRequestDto
{
    public function __construct(
        public ActorDto $actor,
        public string $orderId,
    ) {}
}
