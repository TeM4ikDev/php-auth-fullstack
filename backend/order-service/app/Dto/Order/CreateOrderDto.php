<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Dto\Auth\ActorDto;

final readonly class CreateOrderDto
{
    public function __construct(
        public ActorDto $customer,
        public string $idempotencyKey,
        public array $lines,
    ) {}
}
