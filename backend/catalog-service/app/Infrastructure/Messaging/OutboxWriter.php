<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;
use Illuminate\Support\Str;

/**
 * Пишет событие в outbox_events в рамках той же транзакции, что и бизнес-изменение —
 * вызывается сервисами use case, а не напрямую контроллерами/консьюмерами. Конверт для AMQP
 * ({eventId, type, occurredAt, version, payload}) собирается позже, в catalog:outbox-relay
 * (этап 9) — здесь event_id/routing_key/occurred_at хранятся как обычные колонки таблицы.
 */
final class OutboxWriter
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function append(string $routingKey, array $payload): void
    {
        $this->repository->insert(Entity::OutboxEvent, [
            'event_id' => (string) Str::uuid(),
            'routing_key' => $routingKey,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'occurred_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'published_at' => null,
            'attempts' => 0,
            'last_error' => null,
        ]);
    }
}
