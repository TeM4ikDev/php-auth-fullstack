<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Config\RabbitMqConfig;
use App\Config\RetryConfig;
use App\Dto\RetryMessageDto;
use App\Messaging\Exception\MessageNotConfirmedException;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;
use Throwable;

final class AmqpRetryPublisher implements RetryPublisherInterface
{
    private const CONFIRM_TIMEOUT_SECONDS = 5;

    private ?AMQPStreamConnection $connection = null;

    private ?AMQPChannel $channel = null;

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
        private readonly RetryConfig $retryConfig,
    ) {
    }

    public function scheduleRetry(RetryMessageDto $message): void
    {
        $this->publishToExchange($this->config->retryExchange, (string) $message->failedAttempt, $message->nextAttempt());
    }

    public function sendToDlq(RetryMessageDto $message): void
    {
        $this->publishToExchange($this->config->dlxExchange, '', $message);
    }

    public function republish(string $notificationId, string $event, array $payload): void
    {
        $this->publishToExchange($this->config->exchange, $event, new RetryMessageDto($notificationId, $event, $payload, 1));
    }

    private function publishToExchange(string $exchange, string $routingKey, RetryMessageDto $retry): void
    {
        $channel = $this->channel();

        RetryTopology::declare($channel, $this->config, $this->retryConfig);

        $headers = array_filter(
            [
                'x-event' => $retry->event,
                'x-notification-id' => $retry->notificationId,
                'x-event-id' => $retry->eventId,
                'x-attempt' => $retry->failedAttempt,
            ],
            static fn (mixed $value): bool => $value !== null,
        );

        $message = new AMQPMessage(
            json_encode($retry->payload, JSON_THROW_ON_ERROR),
            [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'application_headers' => new AMQPTable($headers),
            ],
        );

        try {
            $channel->basic_publish($message, $exchange, $routingKey);
            $channel->wait_for_pending_acks(self::CONFIRM_TIMEOUT_SECONDS);
        } catch (Throwable $e) {
            $this->channel = null;
            $this->connection = null;

            throw $e;
        }
    }

    private function channel(): AMQPChannel
    {
        if ($this->connection === null || !$this->connection->isConnected()) {
            $this->connection = $this->connections->create();
            $this->channel = $this->connection->channel();
            $this->channel->set_nack_handler(static fn () => throw new MessageNotConfirmedException());
            $this->channel->confirm_select();
        }

        return $this->channel;
    }
}
