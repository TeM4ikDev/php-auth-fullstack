<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Config\RabbitMqConfig;
use App\Messaging\AmqpEventPublisher;
use App\Messaging\OutboxRelay;
use App\Messaging\RabbitMqConnectionFactory;
use App\Repository\PdoOutboxRepository;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Integration\DatabaseTestCase;

/**
 * Своя PDO-коннекция (не через DatabaseTestCase::$pdo): OutboxRelay сам открывает транзакцию
 * внутри PdoOutboxRepository::transaction(), а PDO не умеет вкладывать beginTransaction() —
 * общая обёртка из DatabaseTestCase тут конфликтовала бы. Чистим вручную в tearDown.
 */
final class OutboxRelayResilienceTest extends TestCase
{
    private const ROUTING_KEY = 'test.outbox.resilience';

    private PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = DatabaseTestCase::connect();
        self::skipUnlessReachable(self::rabbitMqHost(), self::rabbitMqPort(), 'RabbitMQ');
    }

    protected function tearDown(): void
    {
        $this->pdo->exec(sprintf("DELETE FROM outbox_events WHERE routing_key = '%s'", self::ROUTING_KEY));

        parent::tearDown();
    }

    #[Test]
    public function a_row_stays_unpublished_while_the_broker_is_unreachable_and_recovers_once_it_is_back(): void
    {
        $outbox = new PdoOutboxRepository($this->pdo);
        $eventId = $this->uuid();
        $outbox->append($eventId, self::ROUTING_KEY, ['ok' => true]);

        $workingConfig = $this->rabbitMqConfig();
        $unreachableConfig = new RabbitMqConfig('127.0.0.1', 1, $workingConfig->user, $workingConfig->password, $workingConfig->exchange);

        $brokenRelay = new OutboxRelay(
            $outbox,
            new AmqpEventPublisher(new RabbitMqConnectionFactory($unreachableConfig), $unreachableConfig),
        );
        $brokenRelay->runOnce();

        $row = $this->findRow($eventId);
        self::assertNotNull($row);
        self::assertNull($row['published_at'], 'Row must stay unpublished while the broker is unreachable.');
        self::assertSame(1, (int) $row['attempts']);
        self::assertNotNull($row['last_error']);

        // "Брокер снова доступен" — тот же relay, но с рабочим publisher'ом.
        $workingRelay = new OutboxRelay(
            $outbox,
            new AmqpEventPublisher(new RabbitMqConnectionFactory($workingConfig), $workingConfig),
        );
        $workingRelay->runOnce();

        $row = $this->findRow($eventId);
        self::assertNotNull($row);
        self::assertNotNull($row['published_at'], 'Row must be published once the broker is back.');
    }

    private function findRow(string $eventId): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM outbox_events WHERE event_id = :event_id');
        $statement->execute(['event_id' => $eventId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    private function rabbitMqConfig(): RabbitMqConfig
    {
        return new RabbitMqConfig(self::rabbitMqHost(), self::rabbitMqPort(), self::rabbitMqUser(), self::rabbitMqPassword(), 'app_events');
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private static function rabbitMqHost(): string
    {
        return getenv('TEST_RABBITMQ_HOST') ?: '127.0.0.1';
    }

    private static function rabbitMqPort(): int
    {
        return (int) (getenv('TEST_RABBITMQ_PORT') ?: 5672);
    }

    private static function rabbitMqUser(): string
    {
        return getenv('TEST_RABBITMQ_USER') ?: 'guest';
    }

    private static function rabbitMqPassword(): string
    {
        return getenv('TEST_RABBITMQ_PASSWORD') ?: 'guest';
    }

    private static function skipUnlessReachable(string $host, int $port, string $serviceName): void
    {
        $connection = @fsockopen($host, $port, $errno, $errstr, 1.0);

        if ($connection === false) {
            self::markTestSkipped("{$serviceName} is not reachable at {$host}:{$port} ({$errstr}) — skipping.");
        }

        fclose($connection);
    }
}
