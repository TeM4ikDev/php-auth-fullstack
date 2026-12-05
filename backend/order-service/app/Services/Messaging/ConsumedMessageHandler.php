<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Messaging\RetryMessageDto;
use App\Enums\EventType;
use App\Events\ProductChangedEvent;
use App\Events\ProductDeletedEvent;
use App\Events\StockCommitFailedEvent;
use App\Events\StoreChangedEvent;
use App\Events\StockReservationFailedEvent;
use App\Events\StockReservedEvent;
use Illuminate\Contracts\Events\Dispatcher;
use Throwable;

final class ConsumedMessageHandler
{
    public const CONSUMED_EVENTS = [
        EventType::ProductCreated,
        EventType::ProductUpdated,
        EventType::ProductDeleted,
        EventType::StockReserved,
        EventType::StockReservationFailed,
        EventType::StockCommitFailed,
        EventType::StoreUpdated,
    ];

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

        if ($type === null || ! in_array($type, self::CONSUMED_EVENTS, true)) {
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
            EventType::ProductCreated, EventType::ProductUpdated => ProductChangedEvent::fromEnvelope($envelope),
            EventType::ProductDeleted => ProductDeletedEvent::fromEnvelope($envelope),
            EventType::StockReserved => StockReservedEvent::fromEnvelope($envelope),
            EventType::StockCommitFailed => StockCommitFailedEvent::fromEnvelope($envelope),
            EventType::StoreUpdated => StoreChangedEvent::fromEnvelope($envelope),
            default => StockReservationFailedEvent::fromEnvelope($envelope),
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
