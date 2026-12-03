<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Dto\CreateNotificationDto;
use App\Dto\IncomingEventDto;
use App\Enum\NotificationChannel;
use App\Service\NotificationProcessorInterface;

final class OrderPaymentFailedHandler implements EventHandlerInterface
{
    public function __construct(private readonly NotificationProcessorInterface $processor) {}

    public function handle(IncomingEventDto $event): void
    {
        $this->processor->process(
            new CreateNotificationDto(
                $event->type,
                NotificationChannel::Email,
                $event->payload->requireString('email'),
                $event->payload->toArray(),
            ),
            $event,
        );
    }
}
