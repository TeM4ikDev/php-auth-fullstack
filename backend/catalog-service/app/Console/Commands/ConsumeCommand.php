<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Infrastructure\Messaging\EventEnvelope;
use App\Infrastructure\Messaging\Handler\OrderCreatedHandler;
use App\Infrastructure\Messaging\Handler\StockReleaseRequestedHandler;
use App\Infrastructure\Messaging\RabbitMqConfig;
use App\Infrastructure\Messaging\RabbitMqConnectionFactory;
use App\Infrastructure\Messaging\RetryConfig;
use App\Infrastructure\Messaging\RetryPublisher;
use App\Infrastructure\Messaging\RetryTopology;
use Illuminate\Console\Command;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

final class ConsumeCommand extends Command
{
    protected $signature = 'catalog:consume';

    protected $description = 'Consume order.created / stock.release_requested from RabbitMQ';

    private const ROUTING_KEYS = ['order.created', 'stock.release_requested'];

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
        private readonly RetryConfig $retryConfig,
        private readonly RetryPublisher $retryPublisher,
        private readonly OrderCreatedHandler $orderCreated,
        private readonly StockReleaseRequestedHandler $stockReleaseRequested,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $connection = $this->connections->create();
        $channel = $connection->channel();

        RetryTopology::declare($channel, $this->config, $this->retryConfig);

        foreach (self::ROUTING_KEYS as $routingKey) {
            $channel->queue_bind($this->config->queue, $this->config->exchange, $routingKey);
        }

        $channel->basic_qos(0, 1, false);
        $channel->basic_consume($this->config->queue, '', false, false, false, false, $this->onMessage(...));

        $this->info('catalog:consume started, waiting for events...');

        while ($channel->is_consuming()) {
            $channel->wait();
        }

        return self::SUCCESS;
    }

    private function onMessage(AMQPMessage $message): void
    {
        $headers = $message->has('application_headers') ? $message->get('application_headers')->getNativeData() : [];
        $attempt = (int) ($headers['x-attempt'] ?? 1);

        try {
            $envelope = EventEnvelope::fromWireBody($message->getBody());
        } catch (Throwable $e) {
            $this->error('Malformed message, dropping: ' . $e->getMessage());
            $message->ack();

            return;
        }

        $event = (string) ($headers['x-event'] ?? $envelope->type);

        try {
            match ($event) {
                'order.created' => $this->orderCreated->handle($envelope->eventId, $envelope->payload),
                'stock.release_requested' => $this->stockReleaseRequested->handle($envelope->eventId, $envelope->payload),
                default => $this->warn("Unknown event \"{$event}\", acking without processing."),
            };

            $message->ack();
        } catch (Throwable $e) {
            $this->error("Handling [{$event}] attempt {$attempt} failed: " . $e->getMessage());

            if ($attempt > $this->retryConfig->maxAttempts) {
                $this->retryPublisher->sendToDlq($envelope->eventId, $event, $envelope->toArray(), $attempt);
            } else {
                $this->retryPublisher->scheduleRetry($envelope->eventId, $event, $envelope->toArray(), $attempt);
            }

            // Статус уже учтён через retry/DLQ-топологию — не nack, чтобы не плодить второй путь ретрая.
            $message->ack();
        }
    }
}
