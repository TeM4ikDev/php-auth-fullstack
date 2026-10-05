<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use Illuminate\Database\ConnectionInterface;

/**
 * INSERT ... ON CONFLICT DO NOTHING — не insert() через CatalogRepositoryInterface, потому что
 * обычный insert на дубликате бросает исключение и ломает (poisons) всю транзакцию Postgres,
 * а эта проверка обязана пережить дубликат без краха вызывающей транзакции.
 */
final class ProcessedEventGuard
{
    public function __construct(private readonly ConnectionInterface $connection)
    {
    }

    /** @return bool true — событие обрабатывается впервые; false — уже обработано, пропустить. */
    public function markProcessed(string $eventId, string $routingKey): bool
    {
        $inserted = $this->connection->table('processed_events')->insertOrIgnore([
            'event_id' => $eventId,
            'routing_key' => $routingKey,
            'processed_at' => date('Y-m-d H:i:s'),
        ]);

        return $inserted > 0;
    }
}
