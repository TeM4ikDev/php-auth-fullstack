<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Dto\Auth\ActorDto;

final readonly class NewOrderDto
{
    public function __construct(
        public ActorDto $customer,
        public int $storeId,
        public string $currency,
        public string $idempotencyKey,
        public array $items,
    ) {}

    public function totalMinor(): int
    {
        return array_sum(array_map(static fn (NewOrderItemDto $item): int => $item->totalMinor(), $this->items));
    }
}
