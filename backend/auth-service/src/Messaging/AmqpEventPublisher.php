<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Config\RabbitMqConfig;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

final class AmqpEventPublisher
{
    private ?AMQPStreamConnection $connection = null;

    private ?AMQPChannel $channel = null;

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
    ) {
    }

    public function publish(string $routingKey, array $payload): void
    {
        $channel = $this->channel();

        $channel->exchange_declare($this->config->exchange, 'topic', false, true, false);

        $channel->basic_publish($this->message($routingKey, $payload), $this->config->exchange, $routingKey);
    }

    public function publishToQueue(string $queue, string $routingKey, array $payload): void
    {
        $this->channel()->basic_publish($this->message($routingKey, $payload), '', $queue);
    }

    private function message(string $routingKey, array $payload): AMQPMessage
    {
        return new AMQPMessage(
            json_encode($payload, JSON_THROW_ON_ERROR),
            [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'application_headers' => new AMQPTable([
                    'x-event' => $routingKey,
                    'x-attempt' => 1,
                    'x-event-id' => (string) ($payload['eventId'] ?? ''),
                ]),
            ],
        );
    }

    private function channel(): AMQPChannel
    {
        if ($this->connection === null || !$this->connection->isConnected()) {
            $this->connection = $this->connections->create();
            $this->channel = $this->connection->channel();
        }

        return $this->channel;
    }
}
