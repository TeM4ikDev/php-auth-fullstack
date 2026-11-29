<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\IncomingEventDto;
use App\Dto\RetryMessageDto;
use App\Messaging\RetryPublisherInterface;
use Throwable;

final class EventFailureService
{
    public function __construct(
        private readonly RetryPolicy $retryPolicy,
        private readonly RetryPublisherInterface $retryPublisher,
    ) {}

    public function retry(IncomingEventDto $event, Throwable $reason): void
    {
        if ($this->retryPolicy->isExhausted($event->attempt)) {
            $this->bury($event, $reason);

            return;
        }

        $this->log($event, $reason);
        $this->retryPublisher->scheduleRetry($this->message($event));
    }

    public function bury(IncomingEventDto $event, Throwable $reason): void
    {
        $this->log($event, $reason);
        $this->retryPublisher->sendToDlq($this->message($event));
    }

    private function message(IncomingEventDto $event): RetryMessageDto
    {
        return new RetryMessageDto(
            $event->notificationId,
            $event->type,
            $event->payload->toArray(),
            $event->attempt,
            $event->eventId,
        );
    }

    private function log(IncomingEventDto $event, Throwable $reason): void
    {
        error_log(sprintf('Handling [%s] attempt %d failed: %s', $event->type, $event->attempt, $reason->getMessage()));
    }
}
