<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Messaging\RetryMessageDto;
use App\Enums\EventType;
use App\Events\OrderCreatedEvent;
use App\Events\StockReleaseRequestedEvent;
use App\Services\Messaging\RabbitMqConfig;
use App\Services\Messaging\RabbitMqConnectionFactory;
use App\Services\Messaging\RetryConfig;
use App\Services\Messaging\RetryPublisher;
use App\Services\Messaging\RetryTopology;
use Illuminate\Console\Command;
use Illuminate\Contracts\Events\Dispatcher;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

final class ConsumeCommand extends Command
{
    private const CONSUMED_EVENTS = [EventType::OrderCreated, EventType::StockReleaseRequested];

    protected $signature = 'catalog:consume';

    protected $description = 'Consume order.created / stock.release_requested from RabbitMQ';

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
        private readonly RetryConfig $retryConfig,
        private readonly RetryPublisher $retryPublisher,
        private readonly RetryTopology $topology,
        private readonly Dispatcher $events,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $connection = $this->connections->create();
        $channel = $connection->channel();

        $this->topology->declare($channel);

        foreach (self::CONSUMED_EVENTS as $event) {
            $channel->queue_bind($this->config->queue, $this->config->exchange, $event->value);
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
            $envelope = EventEnvelopeDto::fromWireBody($message->getBody());
        } catch (Throwable $e) {
            $this->error('Malformed message, dropping: '.$e->getMessage());
            $message->ack();

            return;
        }

        $event = (string) ($headers['x-event'] ?? $envelope->type);

        if (! $envelope->hasSupportedVersion()) {
            $this->error("Unsupported version {$envelope->version} of [{$event}], sending to the DLQ.");
            $this->retryPublisher->sendToDlq(new RetryMessageDto($envelope, $event, $attempt));
            $message->ack();

            return;
        }

        try {
            $this->dispatchEvent($event, $envelope);
        } catch (Throwable $e) {
            $this->error("Handling [{$event}] attempt {$attempt} failed: ".$e->getMessage());
            $this->retryOrBury(new RetryMessageDto($envelope, $event, $attempt));
        }

        $message->ack();
    }

    private function dispatchEvent(string $event, EventEnvelopeDto $envelope): void
    {
        match (EventType::tryFrom($event)) {
            EventType::OrderCreated => $this->events->dispatch(OrderCreatedEvent::fromEnvelope($envelope)),
            EventType::StockReleaseRequested => $this->events->dispatch(StockReleaseRequestedEvent::fromEnvelope($envelope)),
            default => $this->warn("Unknown event \"{$event}\", acking without processing."),
        };
    }

    private function retryOrBury(RetryMessageDto $failed): void
    {
        if ($failed->attempt > $this->retryConfig->maxAttempts) {
            $this->retryPublisher->sendToDlq($failed);

            return;
        }

        $this->retryPublisher->scheduleRetry($failed);
    }
}
