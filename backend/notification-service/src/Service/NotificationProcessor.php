<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\CreateNotificationDto;
use App\Dto\IncomingEventDto;
use App\Dto\RetryMessageDto;
use App\Messaging\RetryPublisherInterface;
use App\Repository\NotificationRepositoryInterface;
use App\Repository\ProcessedEventRepositoryInterface;
use Throwable;

final class NotificationProcessor implements NotificationProcessorInterface
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
        private readonly NotificationSenderInterface $sender,
        private readonly RetryPolicy $retryPolicy,
        private readonly RetryPublisherInterface $retryPublisher,
        private readonly ProcessedEventRepositoryInterface $processedEvents,
    ) {
    }

    public function process(CreateNotificationDto $dto, IncomingEventDto $event): void
    {
        if ($event->eventId !== null && $this->processedEvents->isProcessed($event->eventId)) {
            return;
        }

        $notification = $event->notificationId !== null ? $this->notifications->findById($event->notificationId) : null;
        $notification ??= $this->notifications->create($dto);

        try {
            $this->sender->send($dto);
            $this->notifications->markSent($notification->id);

            if ($event->eventId !== null) {
                $this->processedEvents->markProcessed($event->eventId, $dto->event);
            }
        } catch (Throwable $e) {
            $this->handleFailure($notification->id, $dto, $event, $e);
        }
    }

    private function handleFailure(string $id, CreateNotificationDto $dto, IncomingEventDto $event, Throwable $e): void
    {
        $attempt = $event->attempt;
        error_log("Notification [{$id}] attempt {$attempt} failed: " . $e->getMessage());

        $message = new RetryMessageDto($id, $dto->event, $dto->payload, $attempt, $event->eventId);

        if ($this->retryPolicy->isExhausted($attempt)) {
            $this->notifications->markFailed($id, $e->getMessage(), deadLettered: true);
            $this->retryPublisher->sendToDlq($message);

            return;
        }

        $this->notifications->markRetrying($id, $e->getMessage());
        $this->retryPublisher->scheduleRetry($message);
    }
}
