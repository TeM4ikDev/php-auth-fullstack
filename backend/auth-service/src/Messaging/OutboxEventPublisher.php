<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Repository\OutboxRepositoryInterface;

final class OutboxEventPublisher implements EventPublisherInterface
{
    public function __construct(private readonly OutboxRepositoryInterface $outbox)
    {
    }

    public function publish(string $routingKey, array $payload): void
    {
        $this->outbox->append($this->generateUuid(), $routingKey, $payload);
    }

    private function generateUuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
