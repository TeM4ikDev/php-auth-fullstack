<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Ingest\OrderItemsDto;

final readonly class OrderItemsReceived
{
    public function __construct(public OrderItemsDto $items) {}
}
