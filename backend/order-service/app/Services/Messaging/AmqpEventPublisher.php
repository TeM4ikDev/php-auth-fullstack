<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Messaging\EventEnvelopeDto;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use Throwable;

final class AmqpEventPublisher implements EventPublisherInterface
{
    private ?AMQPStreamConnection $connection = null;

    private ?AMQPChannel $channel = null;

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
        private readonly AmqpMessageFactory $messages,
        private readonly PublisherConfirms $confirms,
    ) {}

    public function publish(EventEnvelopeDto $envelope): void
    {
        $this->channel()->exchange_declare($this->config->exchange, 'topic', false, true, false);
        $this->send($this->config->exchange, $envelope->type, $envelope);
    }

    public function publishToQueue(string $queue, EventEnvelopeDto $envelope): void
    {
        $this->send('', $queue, $envelope);
    }

    private function send(string $exchange, string $routingKey, EventEnvelopeDto $envelope): void
    {
        $channel = $this->channel();

        $message = $this->messages->create(
            json_encode($envelope->toArray(), JSON_THROW_ON_ERROR),
            ['x-event' => $envelope->type, 'x-attempt' => 1, 'x-event-id' => $envelope->eventId],
        );

        try {
            $channel->basic_publish($message, $exchange, $routingKey);
            $this->confirms->await($channel);
        } catch (Throwable $e) {
            $this->channel = null;
            $this->connection = null;

            throw $e;
        }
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
        if ($this->connection === null || ! $this->connection->isConnected()) {
            $this->connection = $this->connections->create();
            $this->channel = $this->connection->channel();
            $this->confirms->enable($this->channel);
        }

        return $this->channel;
    }
}
