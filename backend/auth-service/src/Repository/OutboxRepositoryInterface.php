<?php

declare(strict_types=1);

namespace App\Repository;

interface OutboxRepositoryInterface
{
    /** @param array<string, mixed> $payload */
    public function append(string $eventId, string $routingKey, array $payload): void;

    /** @return list<array<string, mixed>> */
    public function findUnpublishedForUpdate(int $limit): array;

    public function markPublished(int $id): void;

    public function markFailed(int $id, int $attempts, string $error): void;

    public function transaction(callable $work): mixed;
}
