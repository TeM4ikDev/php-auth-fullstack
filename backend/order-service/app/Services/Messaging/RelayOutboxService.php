<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Outbox\OutboxMessageResponseDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use Throwable;

final class RelayOutboxService
{
    private const BATCH_LIMIT = 50;

    private const MAX_BACKOFF_SECONDS = 300;

    public function __construct(
        private readonly OutboxRepositoryInterface $outbox,
        private readonly EventPublisherInterface $publisher,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function execute(): int
    {
        return $this->transactionManager->transaction(function (): int {
            $published = 0;

            foreach ($this->outbox->lockUnpublished(self::BATCH_LIMIT) as $message) {
                if ($this->publish($message)) {
                    $published++;
                }
            }

            return $published;
        });
    }

    private function publish(OutboxMessageResponseDto $message): bool
    {
        try {
            $this->publisher->publish(EventEnvelopeDto::fromOutboxMessage($message));
            $this->outbox->markPublished($message->id);

            return true;
        } catch (Throwable $e) {
            $this->outbox->markFailed($message->id, $e->getMessage(), now()->addSeconds($this->backoffSeconds($message->attempts)));

            return false;
        }
    }

    private function backoffSeconds(int $previousAttempts): int
    {
        return (int) min(2 ** min($previousAttempts + 1, 16), self::MAX_BACKOFF_SECONDS);
    }
}
