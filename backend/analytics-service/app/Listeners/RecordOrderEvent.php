<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Ingest\OrderEventDto;
use App\Enums\EventType;
use App\Events\OrderEventReceived;
use App\Repositories\Interfaces\OrderEventRepositoryInterface;
use DateTimeImmutable;

final class RecordOrderEvent
{
    public function __construct(private readonly OrderEventRepositoryInterface $orderEvents) {}

    public function handle(OrderEventReceived $event): void
    {
        $this->orderEvents->save(new OrderEventDto(
            $event->eventId,
            EventType::from($event->type),
            $event->orderId,
            $event->userId,
            $event->totalMinor,
            $event->currency,
            new DateTimeImmutable($event->occurredAt),
        ));
    }
}
