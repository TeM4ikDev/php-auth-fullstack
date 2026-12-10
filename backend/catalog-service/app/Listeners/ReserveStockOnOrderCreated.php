<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Stock\OrderItemDto;
use App\Enums\EventType;
use App\Events\OrderCreatedEvent;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Stock\ReserveStockService;

final class ReserveStockOnOrderCreated
{
    public function __construct(
        private readonly ReserveStockService $reserveStock,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(OrderCreatedEvent $event): void
    {
        $this->transactionManager->transaction(function () use ($event): void {
            if (! $this->processedEvents->markProcessedIfNew($event->eventId, EventType::OrderCreated)) {
                return;
            }

            $this->reserveStock->execute($event->orderId, $event->storeId, array_map(
                static fn (array $item): OrderItemDto => new OrderItemDto($item['productId'], $item['quantity']),
                $event->items,
            ));
        });
    }
}
