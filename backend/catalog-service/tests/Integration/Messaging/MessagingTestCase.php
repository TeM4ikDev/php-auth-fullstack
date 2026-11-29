<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Services\Messaging\RabbitMqConfig;
use App\Services\Messaging\RabbitMqConnectionFactory;
use App\Services\Messaging\RetryConfig;
use App\Services\Messaging\RetryTopology;
use Illuminate\Support\Facades\DB;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Tests\Integration\DatabaseTestCase;
use Throwable;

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
        $this->retryConfig = new RetryConfig(2, [200, 200]);
        $this->connections = new RabbitMqConnectionFactory($this->amqpConfig);

        (new RetryTopology($this->amqpConfig, $this->retryConfig))->declare($this->channel());
        $this->purgeQueues();

        DB::table('outbox_events')->delete();
        DB::table('processed_events')->delete();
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
            }
        }
    }
}
