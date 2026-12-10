<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\EventType;
use App\Events\StockReservedEvent;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Services\Saga\MarkStockReservedService;
use App\Services\Saga\StartPaymentService;
use DateTimeImmutable;
use DateTimeZone;

final class StartPaymentOnStockReserved
{
    public function __construct(
        private readonly MarkStockReservedService $markReserved,
        private readonly StartPaymentService $startPayment,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
    ) {}

    public function handle(StockReservedEvent $event): void
    {
        if ($this->processedEvents->isProcessed($event->eventId)) {
            return;
        }

        $this->markReserved->execute($event->orderId, new DateTimeImmutable($event->expiresAt, new DateTimeZone('UTC')));
        $this->startPayment->execute($event->orderId);

        $this->processedEvents->markProcessedIfNew($event->eventId, EventType::StockReserved);
    }
}
