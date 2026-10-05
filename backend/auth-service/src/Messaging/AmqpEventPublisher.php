<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Config\RabbitMqConfig;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

/**
 * Низкоуровневый публикатор конвертов в AMQP — используется только долгоживущим relay-процессом
 * (OutboxRelay), поэтому соединение переиспользуется между вызовами, а не открывается на каждое
 * сообщение. Основной код приложения публикует через EventPublisherInterface (OutboxEventPublisher),
 * этот класс с ним не связан.
 */
final class AmqpEventPublisher
{
    private ?AMQPStreamConnection $connection = null;

    private ?AMQPChannel $channel = null;

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
    ) {
    }

    /** $payload — уже собранный конверт {eventId,type,occurredAt,version,payload}. */
    public function publish(string $routingKey, array $payload): void
    {
        $channel = $this->channel();

        $channel->exchange_declare($this->config->exchange, 'topic', false, true, false);

        $message = new AMQPMessage(
            (string) json_encode($payload, JSON_THROW_ON_ERROR),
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

        $channel->basic_publish($message, $this->config->exchange, $routingKey);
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
