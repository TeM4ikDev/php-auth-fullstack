<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderItemsReceived;
use App\Repositories\Interfaces\ProductRepositoryInterface;

final class RecordOrderItems
{
    public function __construct(private readonly ProductRepositoryInterface $products) {}

    public function handle(OrderItemsReceived $event): void
    {
        $this->products->saveOrderItems($event->items);
    }
}
