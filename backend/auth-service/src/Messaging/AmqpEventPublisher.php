<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Config\RabbitMqConfig;
use App\Messaging\Exception\MessageNotConfirmedException;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;
use Throwable;

final class AmqpEventPublisher
{
    private const CONFIRM_TIMEOUT_SECONDS = 5;

    private ?AMQPStreamConnection $connection = null;

    private ?AMQPChannel $channel = null;

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
    ) {
    }

    public function publish(string $routingKey, array $payload): void
    {
        $this->channel()->exchange_declare($this->config->exchange, 'topic', false, true, false);

        $this->send($this->config->exchange, $routingKey, $this->message($routingKey, $payload));
    }

    public function publishToQueue(string $queue, string $routingKey, array $payload): void
    {
        $this->send('', $queue, $this->message($routingKey, $payload));
    }

    private function send(string $exchange, string $routingKey, AMQPMessage $message): void
    {
        $channel = $this->channel();

        try {
            $channel->basic_publish($message, $exchange, $routingKey);
            $channel->wait_for_pending_acks(self::CONFIRM_TIMEOUT_SECONDS);
        } catch (Throwable $e) {
            $this->channel = null;
            $this->connection = null;

            throw $e;
        }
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
            $this->channel->set_nack_handler(static fn () => throw new MessageNotConfirmedException());
            $this->channel->confirm_select();
        }

        return $this->channel;
    }
}
