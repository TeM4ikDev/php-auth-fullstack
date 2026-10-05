<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Infrastructure\Messaging\RabbitMqConfig;
use App\Infrastructure\Messaging\RabbitMqConnectionFactory;
use App\Infrastructure\Messaging\RetryConfig;
use App\Infrastructure\Messaging\RetryTopology;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;
use Tests\Integration\DatabaseTestCase;

/** Своя топология с префиксом test_catalog_* — не трогает ни прод-очереди catalog, ни другие сервисы. */
abstract class MessagingTestCase extends DatabaseTestCase
{
    protected RabbitMqConfig $amqpConfig;

    protected RetryConfig $retryConfig;

    protected RabbitMqConnectionFactory $connections;

    private ?AMQPStreamConnection $amqpConnection = null;

    private ?AMQPChannel $amqpChannel = null;

    protected function setUp(): void
    {
        parent::setUp();

        self::skipUnlessReachable(self::rabbitMqHost(), self::rabbitMqPort(), 'RabbitMQ');

        $this->amqpConfig = new RabbitMqConfig(
            self::rabbitMqHost(),
            self::rabbitMqPort(),
            self::rabbitMqUser(),
            self::rabbitMqPassword(),
            'test_catalog_app_events',
            'test_catalog_events',
            'test_catalog_retry',
            'test_catalog_requeue',
            'test_catalog_dlx',
            'test_catalog_events.dlq',
        );
        // Короткие TTL — тест не должен ждать production-задержки (5с/25с/125с).
        $this->retryConfig = new RetryConfig(2, [200, 200]);
        $this->connections = new RabbitMqConnectionFactory($this->amqpConfig);

        // Объявить топологию ПЕРЕД очисткой: queue_purge на несуществующую очередь — это
        // channel-level ошибка AMQP, которая закрывает канал навсегда (не только сам вызов).
        RetryTopology::declare($this->channel(), $this->amqpConfig, $this->retryConfig);
        $this->purgeQueues();

        // outbox_events/processed_events — общие таблицы без привязки к тесту; в реальной БД там
        // могут лежать старые неопубликованные строки (например, от ручного smoke-теста). Чистим
        // их внутри транзакции теста — откатится вместе со всем остальным, реальные данные не тронет.
        $this->connection->table('outbox_events')->delete();
        $this->connection->table('processed_events')->delete();
    }

    protected function tearDown(): void
    {
        $this->purgeQueues();
        $this->amqpConnection?->close();

        parent::tearDown();
    }

    protected function channel(): AMQPChannel
    {
        if ($this->amqpConnection === null || !$this->amqpConnection->isConnected()) {
            $this->amqpConnection = $this->connections->create();
            $this->amqpChannel = $this->amqpConnection->channel();
        }

        return $this->amqpChannel;
    }

    /** Полл основной/retry/DLQ очереди через basic_get — без блокирующего consume-цикла. */
    protected function waitForMessage(string $queue, int $timeoutMs = 3000): ?AMQPMessage
    {
        $channel = $this->channel();
        $deadline = microtime(true) + $timeoutMs / 1000;

        while (microtime(true) < $deadline) {
            $message = $channel->basic_get($queue);

            if ($message !== null) {
                $message->ack();

                return $message;
            }

            usleep(50_000);
        }

        return null;
    }

    private function purgeQueues(): void
    {
        $channel = $this->channel();

        foreach ([
            $this->amqpConfig->queue,
            $this->amqpConfig->dlqQueue,
            $this->amqpConfig->retryQueue(1),
            $this->amqpConfig->retryQueue(2),
        ] as $queue) {
            try {
                $channel->queue_purge($queue);
            } catch (Throwable) {
                // очередь ещё не объявлена на первом запуске — не фатально
            }
        }
    }
}
