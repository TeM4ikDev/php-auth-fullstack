<?php

declare(strict_types=1);

namespace App\EventHandler;

final class OrderConfirmedHandler implements EventHandlerInterface
{
    public function handle(array $payload, int $attempt, ?string $notificationId, ?string $eventId): void
    {
        // Order Service не реализован в этом проекте — обработчик оставлен пустым
    }
}
