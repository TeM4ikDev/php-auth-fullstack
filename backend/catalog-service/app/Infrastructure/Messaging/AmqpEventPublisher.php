<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use App\Domain\Messaging\EventPublisherInterface;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

/**
 * В отличие от auth-service/notification-service (новое TCP-соединение на каждое сообщение),
 * здесь соединение переиспользуется между вызовами — это важно для долгоживущих процессов
 * (outbox-relay, consumer), которые публикуют много сообщений за свою жизнь.
 */
final class AmqpEventPublisher implements EventPublisherInterface
{
    private ?AMQPStreamConnection $connection = null;

    private ?AMQPChannel $channel = null;

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
    ) {
    }

    /**
     * $payload — это уже полный конверт {eventId,type,occurredAt,version,payload}, собранный
     * вызывающим (PublishOutboxBatch); x-event/x-attempt/x-event-id — те же заголовки, что
     * понимает RetryTopology при повторной доставке.
     */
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

    public function close(): void
    {
        $this->channel?->close();
        $this->connection?->close();
        $this->channel = null;
        $this->connection = null;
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
