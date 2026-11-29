<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Для Feature/Integration-тестов, которым нужны настоящие Eloquent-репозитории поверх реального
 * Postgres (миграции используют Postgres-специфичный SQL — частичные индексы и т.п., поэтому
 * sqlite из phpunit.xml для них не подходит). Коннекшн "pgsql" переопределяется на TEST_DB_*,
 * каждый тест оборачивается в транзакцию, которая откатывается в tearDown.
 */
abstract class RealDatabaseTestCase extends TestCase
{
    private static bool $isMigrated = false;

    protected function setUp(): void
    {
        parent::setUp();

        self::skipUnlessReachable(self::dbHost(), self::dbPort(), 'Postgres');

        config(['database.default' => 'pgsql']);
        config(['database.connections.pgsql' => [
            'driver' => 'pgsql',
            'host' => self::dbHost(),
            'port' => self::dbPort(),
            'database' => self::dbName(),
            'username' => self::dbUser(),
            'password' => self::dbPassword(),
            'charset' => 'utf8',
            'prefix' => '',
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ]]);
        DB::purge('pgsql');
        $this->migrateOnce();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();

        parent::tearDown();
    }

    private function migrateOnce(): void
    {
        if (self::$isMigrated) {
            return;
        }

        Artisan::call('migrate', ['--force' => true]);
        self::$isMigrated = true;
    }

    protected static function dbHost(): string
    {
        return getenv('TEST_DB_HOST') ?: '127.0.0.1';
    }

    protected static function dbPort(): int
    {
        return (int) (getenv('TEST_DB_PORT') ?: 45432);
    }

    protected static function dbName(): string
    {
        return getenv('TEST_DB_NAME') ?: 'catalog_test';
    }

    protected static function dbUser(): string
    {
        return getenv('TEST_DB_USER') ?: 'catalog';
    }

    protected static function dbPassword(): string
    {
        return getenv('TEST_DB_PASSWORD') ?: 'catalog';
    }

    protected static function redisHost(): string
    {
        return getenv('TEST_REDIS_HOST') ?: '127.0.0.1';
    }

    protected static function redisPort(): int
    {
        return (int) (getenv('TEST_REDIS_PORT') ?: 6379);
    }

    protected static function rabbitMqHost(): string
    {
        return getenv('TEST_RABBITMQ_HOST') ?: '127.0.0.1';
    }

    protected static function rabbitMqPort(): int
    {
        return (int) (getenv('TEST_RABBITMQ_PORT') ?: 5672);
    }

    protected static function rabbitMqUser(): string
    {
        return getenv('TEST_RABBITMQ_USER') ?: 'guest';
    }

    protected static function rabbitMqPassword(): string
    {
        return getenv('TEST_RABBITMQ_PASSWORD') ?: 'guest';
    }

    protected static function minioEndpoint(): string
    {
        return getenv('TEST_MINIO_ENDPOINT') ?: 'http://127.0.0.1:9000';
    }

    protected static function skipUnlessReachable(string $host, int $port, string $serviceName): void
    {
        $connection = @fsockopen($host, $port, $errno, $errstr, 1.0);

        if ($connection === false) {
            self::markTestSkipped("{$serviceName} is not reachable at {$host}:{$port} ({$errstr}) — skipping.");
        }

        fclose($connection);
    }

    /** @return array{0: string, 1: int} */
    protected static function parseHostPort(string $uri, int $defaultPort): array
    {
        $parts = parse_url($uri);

        return [$parts['host'] ?? '127.0.0.1', $parts['port'] ?? $defaultPort];
    }
}
