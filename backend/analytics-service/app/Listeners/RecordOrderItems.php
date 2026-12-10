<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Ingest\OrderItemsDto;
use App\Dto\Ingest\OrderLineDto;
use App\Events\OrderItemsReceived;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use DateTimeImmutable;

final class RecordOrderItems
{
    public function __construct(private readonly ProductRepositoryInterface $products) {}

    public function handle(OrderItemsReceived $event): void
    {
        $this->products->saveOrderItems(new OrderItemsDto(
            $event->eventId,
            $event->orderId,
            $event->currency,
            new DateTimeImmutable($event->occurredAt),
            array_map(
                static fn (array $item): OrderLineDto => new OrderLineDto(
                    $item['productId'],
                    $item['name'],
                    $item['quantity'],
                    $item['priceMinor'],
                ),
                $event->items,
            ),
        ));
    }
}
