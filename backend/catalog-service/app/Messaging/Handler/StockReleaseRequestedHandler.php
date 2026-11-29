<?php

declare(strict_types=1);

namespace App\Messaging\Handler;

use App\Enums\EventType;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Stock\ReleaseStockService;

final class StockReleaseRequestedHandler
{
    public function __construct(
        private readonly ReleaseStockService $releaseStock,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function handle(string $eventId, array $payload): void
    {
        $this->transactionManager->transaction(function () use ($eventId, $payload): void {
            if (!$this->processedEvents->markProcessedIfNew($eventId, EventType::StockReleaseRequested)) {
                return;
            }

            $this->releaseStock->execute((string) $payload['orderId'], (string) ($payload['reason'] ?? 'order_cancelled'));
        });
    }
}
