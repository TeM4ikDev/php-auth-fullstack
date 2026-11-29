<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Repository\OutboxRepositoryInterface;
use Throwable;

final class OutboxRelay
{
    private const BATCH_LIMIT = 50;

    private const IDLE_SLEEP_SECONDS = 2;

    public function __construct(
        private readonly OutboxRepositoryInterface $outbox,
        private readonly AmqpEventPublisher $publisher,
    ) {
    }

    public function run(): void
    {
        while (true) {
            if ($this->runOnce() === 0) {
                sleep(self::IDLE_SLEEP_SECONDS);
            }
        }
    }

    public function runOnce(): int
    {
        return $this->outbox->transaction(function (): int {
            $rows = $this->outbox->findUnpublishedForUpdate(self::BATCH_LIMIT);

            foreach ($rows as $row) {
                $this->publishOne($row);
            }

            return count($rows);
        });
    }

    private function publishOne(array $row): void
    {
        try {
            $envelope = EventEnvelope::fromOutboxRow($row);

            $this->publisher->publish($envelope->type, $envelope->toArray());

            $this->outbox->markPublished((int) $row['id']);
        } catch (Throwable $e) {
            $this->outbox->markFailed((int) $row['id'], (int) $row['attempts'] + 1, $e->getMessage());
        }
    }
}
