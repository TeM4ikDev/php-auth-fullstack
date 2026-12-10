<?php

declare(strict_types=1);

namespace App\Repositories\ClickHouse;

use App\Infrastructure\ClickHouse\ClickHouseClient;
use App\Repositories\Interfaces\SchemaRepositoryInterface;

final class SchemaRepository implements SchemaRepositoryInterface
{
    private const STATEMENTS = [
        <<<'SQL'
        CREATE TABLE IF NOT EXISTS user_registrations (
            event_id String,
            user_id UInt64,
            occurred_at DateTime64(6, 'UTC')
        ) ENGINE = ReplacingMergeTree ORDER BY (occurred_at, event_id)
        SQL,
        <<<'SQL'
        CREATE TABLE IF NOT EXISTS order_events (
            event_id String,
            event_type LowCardinality(String),
            order_id String,
            user_id UInt64,
            total_minor UInt64,
            currency LowCardinality(String),
            occurred_at DateTime64(6, 'UTC')
        ) ENGINE = ReplacingMergeTree ORDER BY (occurred_at, event_id)
        SQL,
        <<<'SQL'
        CREATE TABLE IF NOT EXISTS order_items (
            event_id String,
            order_id String,
            product_id UInt64,
            name String,
            quantity UInt64,
            price_minor UInt64,
            currency LowCardinality(String),
            occurred_at DateTime64(6, 'UTC')
        ) ENGINE = ReplacingMergeTree ORDER BY (occurred_at, event_id, product_id)
        SQL,
        <<<'SQL'
        CREATE TABLE IF NOT EXISTS stock_levels (
            product_id UInt64,
            available UInt64,
            version DateTime64(6, 'UTC')
        ) ENGINE = ReplacingMergeTree(version) ORDER BY product_id
        SQL,
        <<<'SQL'
        CREATE TABLE IF NOT EXISTS catalog_products (
            product_id UInt64,
            name String,
            removed UInt8,
            version DateTime64(6, 'UTC')
        ) ENGINE = ReplacingMergeTree(version) ORDER BY product_id
        SQL,
        <<<'SQL'
        CREATE TABLE IF NOT EXISTS search_queries (
            event_id String,
            query String,
            store_id UInt64,
            filtered UInt8,
            results UInt64,
            occurred_at DateTime64(6, 'UTC')
        ) ENGINE = ReplacingMergeTree ORDER BY (occurred_at, event_id)
        SQL,
    ];

    public function __construct(private readonly ClickHouseClient $client) {}

    public function install(): void
    {
        foreach (self::STATEMENTS as $statement) {
            $this->client->execute($statement);
        }
    }
}
