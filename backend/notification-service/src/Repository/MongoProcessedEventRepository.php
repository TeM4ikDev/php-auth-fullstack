<?php

declare(strict_types=1);

namespace App\Repository;

use App\Config\MongoConfig;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Client;
use MongoDB\Collection;

/**
 * Защита от дублей при повторной доставке одного и того же события (например, redelivery
 * неподтверждённого сообщения после сбоя consumer'а до ack). eventId приходит из конверта
 * {eventId,type,occurredAt,version,payload} — см. EventConsumer. TTL на processedAt — запись
 * не растёт неограниченно, старые отметки не нужны для дедупликации свежих событий.
 */
final class MongoProcessedEventRepository implements ProcessedEventRepositoryInterface
{
    private const TTL_SECONDS = 30 * 24 * 60 * 60;

    private readonly Collection $collection;

    public function __construct(MongoConfig $config)
    {
        $client = new Client($config->uri);
        $this->collection = $client->selectCollection($config->database, 'processed_events');

        $this->collection->createIndex(['eventId' => 1], ['unique' => true]);
        $this->collection->createIndex(['processedAt' => 1], ['expireAfterSeconds' => self::TTL_SECONDS]);
    }

    public function isProcessed(string $eventId): bool
    {
        return $this->collection->findOne(['eventId' => $eventId]) !== null;
    }

    public function markProcessed(string $eventId, string $routingKey): void
    {
        $this->collection->insertOne([
            'eventId' => $eventId,
            'routingKey' => $routingKey,
            'processedAt' => new UTCDateTime(),
        ]);
    }
}
