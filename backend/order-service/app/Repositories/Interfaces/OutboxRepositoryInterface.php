<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Outbox\OutboxEventDto;
use DateTimeInterface;

interface OutboxRepositoryInterface
{
    public function record(OutboxEventDto $event): void;

    public function lockUnpublished(int $limit): array;

    public function getByTypes(array $types, int $afterId, int $limit): array;

    public function markPublished(int $id): void;

    public function markFailed(int $id, string $error, DateTimeInterface $nextAttemptAt): void;
}
