<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Messaging\RetryMessageDto;
use App\Enums\EventType;
use App\Events\CategoryChangedEvent;
use App\Events\ProductChangedEvent;
use App\Events\ProductDeletedEvent;
use App\Events\StockChangedEvent;
use App\Events\StoreChangedEvent;
use Illuminate\Contracts\Events\Dispatcher;
use Throwable;

final class ConsumedMessageHandler
{
    public function __construct(
        private readonly RetryPublisherInterface $retryPublisher,
        private readonly RetryConfig $retryConfig,
        private readonly Dispatcher $events,
    ) {}

    public function handle(string $body, array $headers): ?string
    {
        try {
            $envelope = EventEnvelopeDto::fromWireBody($body);
        } catch (Throwable $e) {
            return 'Malformed message, dropping: '.$e->getMessage();
        }

        $event = (string) ($headers['x-event'] ?? $envelope->type);
        $message = new RetryMessageDto($envelope, $event, (int) ($headers['x-attempt'] ?? 1));

        if (! $envelope->hasSupportedVersion()) {
            $this->retryPublisher->sendToDlq($message);

            return "Unsupported version {$envelope->version} of [{$event}] {$envelope->eventId}, sent to the DLQ.";
        }

        $type = EventType::tryFrom($event);

        if ($type === null) {
            return "Unknown event \"{$event}\", acking without processing.";
        }

        try {
            $this->events->dispatch($this->toEvent($type, $envelope));
        } catch (Throwable $e) {
            $this->retryOrBury($message);

            return "Handling [{$event}] {$envelope->eventId} attempt {$message->attempt} failed: ".$e->getMessage();
        }

        return null;
    }

    private function toEvent(EventType $type, EventEnvelopeDto $envelope): object
    {
        return match ($type) {
            EventType::ProductCreated, EventType::ProductUpdated => ProductChangedEvent::fromEnvelope($type, $envelope),
            EventType::ProductDeleted => new ProductDeletedEvent($envelope->requiredEventId(), $envelope->integer('id'), $envelope->sequence()),
            EventType::StockChanged => StockChangedEvent::fromEnvelope($envelope),
            EventType::CategoryCreated, EventType::CategoryUpdated => CategoryChangedEvent::fromEnvelope($type, $envelope, false),
            EventType::CategoryDeleted => CategoryChangedEvent::fromEnvelope($type, $envelope, true),
            EventType::StoreUpdated => StoreChangedEvent::fromEnvelope($envelope),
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
