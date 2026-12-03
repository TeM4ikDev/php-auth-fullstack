<?php

declare(strict_types=1);

namespace Tests\Doubles;

use App\Repository\OutboxRepositoryInterface;

final class InMemoryOutboxRepository implements OutboxRepositoryInterface
{
    public array $rows = [];

    private int $nextId = 1;

    public function findByRoutingKey(string $routingKey, int $afterId, int $limit): array
    {
        $found = array_filter(
            $this->rows,
            static fn (array $row): bool => $row['routing_key'] === $routingKey && $row['id'] > $afterId,
        );

        return array_slice(array_values($found), 0, $limit);
    }

    public function append(string $eventId, string $routingKey, array $payload): void
    {
        $this->rows[] = [
            'id' => $this->nextId++,
            'event_id' => $eventId,
            'routing_key' => $routingKey,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'occurred_at' => gmdate('Y-m-d H:i:s'),
            'published_at' => null,
            'attempts' => 0,
            'last_error' => null,
        ];
    }

    public function findUnpublishedForUpdate(int $limit): array
    {
        $unpublished = array_values(array_filter($this->rows, static fn (array $row): bool => $row['published_at'] === null));

        return array_slice($unpublished, 0, $limit);
    }

    public function markPublished(int $id): void
    {
        foreach ($this->rows as &$row) {
            if ($row['id'] === $id) {
                $row['published_at'] = gmdate('Y-m-d H:i:s');
            }
        }
    }

    public function markFailed(int $id, int $attempts, string $error): void
    {
        foreach ($this->rows as &$row) {
            if ($row['id'] === $id) {
                $row['attempts'] = $attempts;
                $row['last_error'] = $error;
            }
        }
    }

    public function transaction(callable $work): mixed
    {
        return $work();
    }
}
