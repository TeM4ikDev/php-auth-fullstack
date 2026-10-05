<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Messaging\EventPublisherInterface;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Messaging\EventEnvelope;
use Throwable;

/**
 * Один инстанс relay-процесса (catalog-outbox-relay) — поэтому обычный FOR UPDATE достаточен,
 * без FOR UPDATE SKIP LOCKED (нужен только при нескольких конкурентных воркерах).
 */
final class PublishOutboxBatch
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly EventPublisherInterface $publisher,
    ) {
    }

    public function handle(int $limit): int
    {
        return $this->repository->transaction(function () use ($limit): int {
            $rows = $this->repository->lockForUpdate(
                Entity::OutboxEvent,
                [['published_at', 'IS', null]],
                ['id' => 'asc'],
                $limit,
            );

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

            $this->repository->update(Entity::OutboxEvent, (int) $row['id'], [
                'published_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            $this->repository->update(Entity::OutboxEvent, (int) $row['id'], [
                'attempts' => (int) $row['attempts'] + 1,
                'last_error' => $e->getMessage(),
            ]);
        }
    }
}
