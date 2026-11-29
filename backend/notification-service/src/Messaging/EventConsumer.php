<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Config\RabbitMqConfig;
use App\Config\RetryConfig;
use App\EventHandler\EventDispatcher;
use PhpAmqpLib\Message\AMQPMessage;

final class EventConsumer
{
    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
        private readonly RetryConfig $retryConfig,
        private readonly IncomingMessageDecoder $decoder,
        private readonly EventDispatcher $dispatcher,
    ) {}

    public function run(): void
    {
        $connection = $this->connections->create();
        $channel = $connection->channel();

        RetryTopology::declare($channel, $this->config, $this->retryConfig);

        foreach ($this->dispatcher->types() as $routingKey) {
            $channel->queue_bind($this->config->queue, $this->config->exchange, $routingKey);
        }

        $channel->basic_qos(0, 1, false);
        $channel->basic_consume($this->config->queue, '', false, false, false, false, $this->handle(...));

        while ($channel->is_consuming()) {
            $channel->wait();
        }
    }

    private function handle(AMQPMessage $message): void
    {
        $headers = $message->has('application_headers')
            ? $message->get('application_headers')->getNativeData()
            : [];

        $this->dispatcher->dispatch(
            $this->decoder->decode($message->getBody(), $headers, (string) $message->getRoutingKey()),
        );
        $message->ack();
    }
}
