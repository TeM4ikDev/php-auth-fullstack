<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

/**
 * Пересылает НЕУДАЧНО обработанные входящие сообщения (order.created, stock.release_requested)
 * в retry/DLX exchange'ы — отдельно от AmqpEventPublisher, который публикует НОВЫЕ бизнес-события
 * в app_events. Новое соединение на вызов: ошибки здесь редки, в отличие от обычной публикации.
 */
final class RetryPublisher
{
    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
    ) {
    }

    public function scheduleRetry(string $eventId, string $event, array $envelope, int $failedAttempt): void
    {
        $this->publishToExchange($this->config->retryExchange, (string) $failedAttempt, $eventId, $event, $envelope, $failedAttempt + 1);
    }

    public function sendToDlq(string $eventId, string $event, array $envelope, int $attempt): void
    {
        $this->publishToExchange($this->config->dlxExchange, '', $eventId, $event, $envelope, $attempt);
    }

    private function publishToExchange(string $exchange, string $routingKey, string $eventId, string $event, array $envelope, int $attemptHeader): void
    {
        $connection = $this->connections->create();

        try {
            $channel = $connection->channel();

            $message = new AMQPMessage((string) json_encode($envelope, JSON_THROW_ON_ERROR), [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'application_headers' => new AMQPTable([
                    'x-event' => $event,
                    'x-event-id' => $eventId,
                    'x-attempt' => $attemptHeader,
                ]),
            ]);

            $channel->basic_publish($message, $exchange, $routingKey);
            $channel->close();
        } finally {
            $connection->close();
        }
    }
}
