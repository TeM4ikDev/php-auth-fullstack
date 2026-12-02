<?php

declare(strict_types=1);

namespace App\Dto\Order;

final readonly class OrderLineDto
{
    public function __construct(
        public int $productId,
        public int $quantity,
    ) {}
}
