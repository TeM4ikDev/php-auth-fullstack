<?php

declare(strict_types=1);

namespace App\Repository;

interface OutboxRepositoryInterface
{
    public function append(string $eventId, string $routingKey, array $payload): void;

    public function findUnpublishedForUpdate(int $limit): array;

    public function findByRoutingKey(string $routingKey, int $afterId, int $limit): array;

    public function markPublished(int $id): void;

    public function markFailed(int $id, int $attempts, string $error): void;

    public function transaction(callable $work): mixed;
}
