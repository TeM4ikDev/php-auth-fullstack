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
        $channel = $this->channel();
        $channel->exchange_declare($this->config->exchange, 'topic', false, true, false);

        $message = $this->messages->create(
            json_encode($envelope->toArray(), JSON_THROW_ON_ERROR),
            ['x-event' => $envelope->type, 'x-attempt' => 1, 'x-event-id' => $envelope->eventId],
        );

        try {
            $channel->basic_publish($message, $this->config->exchange, $envelope->type);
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
