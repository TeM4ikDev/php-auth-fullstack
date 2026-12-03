<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Messaging\RetryMessageDto;
use App\Enums\EventType;
use App\Events\OrderCreatedEvent;
use App\Events\OrderPaidEvent;
use App\Events\StockReleaseRequestedEvent;
use App\Events\StockReturnRequestedEvent;
use Illuminate\Contracts\Events\Dispatcher;
use Throwable;

final class ConsumedMessageHandler
{
    public const CONSUMED_EVENTS = [
        EventType::OrderCreated,
        EventType::OrderPaid,
        EventType::StockReleaseRequested,
        EventType::StockReturnRequested,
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

            return "Unsupported version {$envelope->version} of [{$event}], sent to the DLQ.";
        }

        if (! in_array(EventType::tryFrom($event), self::CONSUMED_EVENTS, true)) {
            return "Unknown event \"{$event}\", acking without processing.";
        }

        try {
            $this->events->dispatch($this->toEvent(EventType::from($event), $envelope));
        } catch (Throwable $e) {
            $this->retryOrBury($message);

            return "Handling [{$event}] attempt {$message->attempt} failed: ".$e->getMessage();
        }

        return null;
    }

    private function toEvent(EventType $type, EventEnvelopeDto $envelope): object
    {
        return match ($type) {
            EventType::OrderCreated => OrderCreatedEvent::fromEnvelope($envelope),
            EventType::OrderPaid => OrderPaidEvent::fromEnvelope($envelope),
            EventType::StockReturnRequested => StockReturnRequestedEvent::fromEnvelope($envelope),
            default => StockReleaseRequestedEvent::fromEnvelope($envelope),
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
