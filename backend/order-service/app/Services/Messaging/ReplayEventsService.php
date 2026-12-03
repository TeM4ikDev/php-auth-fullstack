<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Enums\EventType;
use App\Repositories\Interfaces\OutboxRepositoryInterface;

final class ReplayEventsService
{
    private const BATCH_LIMIT = 200;

    private const REPLAYED = [
        EventType::OrderCreated,
        EventType::OrderPaid,
        EventType::OrderConfirmed,
        EventType::OrderShipped,
        EventType::OrderCompleted,
        EventType::OrderCancelled,
        EventType::OrderPaymentFailed,
        EventType::OrderRefunded,
    ];

    public function __construct(
        private readonly OutboxRepositoryInterface $outbox,
        private readonly EventPublisherInterface $publisher,
    ) {}

    public function execute(string $queue): int
    {
        $sent = 0;
        $lastId = 0;

        while (($batch = $this->outbox->getByTypes(self::REPLAYED, $lastId, self::BATCH_LIMIT)) !== []) {
            foreach ($batch as $message) {
                $this->publisher->publishToQueue($queue, EventEnvelopeDto::fromOutboxMessage($message));
                $lastId = $message->id;
                $sent++;
            }
        }

        return $sent;
    }
}
