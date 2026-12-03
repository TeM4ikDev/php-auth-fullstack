<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

final class PdoOutboxRepository implements OutboxRepositoryInterface
{
    private const COLUMNS = 'id, event_id, routing_key, payload, occurred_at, published_at, attempts, last_error';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function append(string $eventId, string $routingKey, array $payload): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO outbox_events (event_id, routing_key, payload) VALUES (:event_id, :routing_key, :payload)',
        );

        $statement->execute([
            'event_id' => $eventId,
            'routing_key' => $routingKey,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
        ]);
    }

    public function findUnpublishedForUpdate(int $limit): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM outbox_events WHERE published_at IS NULL ORDER BY id ASC LIMIT :limit FOR UPDATE',
        );
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findByRoutingKey(string $routingKey, int $afterId, int $limit): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM outbox_events WHERE routing_key = :routing_key AND id > :after ORDER BY id ASC LIMIT :limit',
        );
        $statement->bindValue('routing_key', $routingKey);
        $statement->bindValue('after', $afterId, PDO::PARAM_INT);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function markPublished(int $id): void
    {
        $statement = $this->pdo->prepare('UPDATE outbox_events SET published_at = NOW() WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function markFailed(int $id, int $attempts, string $error): void
    {
        $statement = $this->pdo->prepare('UPDATE outbox_events SET attempts = :attempts, last_error = :error WHERE id = :id');
        $statement->execute(['id' => $id, 'attempts' => $attempts, 'error' => mb_substr($error, 0, 2000)]);
    }

    public function transaction(callable $work): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $e) {
            $this->pdo->rollBack();

            throw $e;
        }
    }
}
