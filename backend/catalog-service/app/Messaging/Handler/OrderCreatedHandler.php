<?php

declare(strict_types=1);

namespace App\Messaging\Handler;

use App\Enums\EventType;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Stock\ReserveStockService;

final class OrderCreatedHandler
{
    public function __construct(
        private readonly ReserveStockService $reserveStock,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(string $eventId, array $payload): void
    {
        $this->transactionManager->transaction(function () use ($eventId, $payload): void {
            if (!$this->processedEvents->markProcessedIfNew($eventId, EventType::OrderCreated)) {
                return;
            }

            $items = array_map(
                static fn (array $item): array => [
                    'productId' => (int) $item['productId'],
                    'quantity' => (int) $item['quantity'],
                ],
                (array) $payload['items'],
            );

            $this->reserveStock->execute((string) $payload['orderId'], (int) $payload['storeId'], $items);
        });
    }
}
