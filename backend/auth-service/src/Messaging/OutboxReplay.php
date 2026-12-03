<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Repository\OutboxRepositoryInterface;

final class OutboxReplay
{
    private const BATCH_LIMIT = 200;

    public function __construct(
        private readonly OutboxRepositoryInterface $outbox,
        private readonly AmqpEventPublisher $publisher,
    ) {
    }

    public function replay(string $routingKey, string $queue): int
    {
        $sent = 0;
        $lastId = 0;

        while (($rows = $this->outbox->findByRoutingKey($routingKey, $lastId, self::BATCH_LIMIT)) !== []) {
            foreach ($rows as $row) {
                $this->publisher->publishToQueue($queue, $routingKey, EventEnvelope::fromOutboxRow($row)->toArray());
                $lastId = (int) $row['id'];
                $sent++;
            }
        }

        return $sent;
    }
}
