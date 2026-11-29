<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Wire\AMQPTable;

final class RetryTopology
{
    public function __construct(
        private readonly RabbitMqConfig $config,
        private readonly RetryConfig $retryConfig,
    ) {}

    public function declare(AMQPChannel $channel): void
    {
        $channel->exchange_declare($this->config->exchange, 'topic', false, true, false);
        $channel->queue_declare($this->config->queue, false, true, false, false);

        $channel->exchange_declare($this->config->requeueExchange, 'fanout', false, true, false);
        $channel->queue_bind($this->config->queue, $this->config->requeueExchange);

        $channel->exchange_declare($this->config->retryExchange, 'direct', false, true, false);

        foreach ($this->retryConfig->delaysMs as $index => $delayMs) {
            $attempt = $index + 1;
            $channel->queue_declare($this->config->retryQueue($attempt), false, true, false, false, false, new AMQPTable([
                'x-message-ttl' => $delayMs,
                'x-dead-letter-exchange' => $this->config->requeueExchange,
            ]));
            $channel->queue_bind($this->config->retryQueue($attempt), $this->config->retryExchange, (string) $attempt);
        }

        $channel->exchange_declare($this->config->dlxExchange, 'fanout', false, true, false);
        $channel->queue_declare($this->config->dlqQueue, false, true, false, false);
        $channel->queue_bind($this->config->dlqQueue, $this->config->dlxExchange);
    }
}
