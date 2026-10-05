<?php

declare(strict_types=1);

namespace Tests\Integration;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\ConnectionInterface;

abstract class DatabaseTestCase extends IntegrationTestCase
{
    protected ConnectionInterface $connection;

    protected function setUp(): void
    {
        self::skipUnlessReachable(self::dbHost(), self::dbPort(), 'Postgres');

        $capsule = new Capsule();
        $capsule->addConnection([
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
        ]);

        $this->connection = $capsule->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();
    }
}
