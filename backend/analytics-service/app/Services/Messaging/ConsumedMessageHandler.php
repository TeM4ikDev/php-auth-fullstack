<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Ingest\OrderEventDto;
use App\Dto\Ingest\OrderItemsDto;
use App\Dto\Ingest\ProductNameDto;
use App\Dto\Ingest\StockLevelDto;
use App\Dto\Ingest\SearchQueryDto;
use App\Dto\Ingest\UserRegistrationDto;
use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Messaging\RetryMessageDto;
use App\Enums\EventType;
use App\Events\OrderEventReceived;
use App\Events\OrderItemsReceived;
use App\Events\ProductNameReceived;
use App\Events\StockLevelReceived;
use App\Events\SearchPerformedEvent;
use App\Events\UserRegisteredEvent;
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
            EventType::UserRegistered => new UserRegisteredEvent(UserRegistrationDto::fromEnvelope($envelope)),
            EventType::SearchPerformed => new SearchPerformedEvent(SearchQueryDto::fromEnvelope($envelope)),
            EventType::OrderConfirmed => new OrderItemsReceived(OrderItemsDto::fromEnvelope($envelope)),
            EventType::StockChanged => new StockLevelReceived(StockLevelDto::fromEnvelope($envelope)),
            EventType::ProductCreated, EventType::ProductUpdated => new ProductNameReceived(ProductNameDto::fromEnvelope($envelope, false)),
            EventType::ProductDeleted => new ProductNameReceived(ProductNameDto::fromEnvelope($envelope, true)),
            default => new OrderEventReceived(OrderEventDto::fromEnvelope($type, $envelope)),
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
