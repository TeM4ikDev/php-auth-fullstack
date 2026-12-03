<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Messaging\RetryMessageDto;

final class RetryPublisher implements RetryPublisherInterface
{
    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
        private readonly AmqpMessageFactory $messages,
        private readonly PublisherConfirms $confirms,
    ) {}

    public function scheduleRetry(RetryMessageDto $failed): void
    {
        $this->publishToExchange($this->config->retryExchange, (string) $failed->attempt, $failed->nextAttempt());
    }

    public function sendToDlq(RetryMessageDto $exhausted): void
    {
        $this->publishToExchange($this->config->dlxExchange, '', $exhausted);
    }

    private function publishToExchange(string $exchange, string $routingKey, RetryMessageDto $retry): void
    {
        $connection = $this->connections->create();

        try {
            $channel = $connection->channel();
            $this->confirms->enable($channel);
            $message = $this->messages->create(
                json_encode($retry->envelope->toArray(), JSON_THROW_ON_ERROR),
                ['x-event' => $retry->event, 'x-event-id' => $retry->envelope->eventId, 'x-attempt' => $retry->attempt],
            );
            $channel->basic_publish($message, $exchange, $routingKey);
            $this->confirms->await($channel);
            $channel->close();
        } finally {
            $connection->close();
        }
    }
}
