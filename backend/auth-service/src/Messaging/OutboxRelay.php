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
        for (;;) {
            if ($this->runOnce() === 0) {
                sleep(self::IDLE_SLEEP_SECONDS);
            }
        }
    }

    public function runOnce(): int
    {
        return $this->outbox->transaction(function (): int {
            $published = 0;

            foreach ($this->outbox->findUnpublishedForUpdate(self::BATCH_LIMIT) as $row) {
                if ($this->publishOne($row)) {
                    $published++;
                }
            }

            return $published;
        });
    }

    private function publishOne(array $row): bool
    {
        try {
            $envelope = EventEnvelope::fromOutboxRow($row);

            $this->publisher->publish($envelope->type, $envelope->toArray());

            $this->outbox->markPublished((int) $row['id']);

            return true;
        } catch (Throwable $e) {
            $this->outbox->markFailed((int) $row['id'], (int) $row['attempts'] + 1, $e->getMessage());

            return false;
        }
    }
}
