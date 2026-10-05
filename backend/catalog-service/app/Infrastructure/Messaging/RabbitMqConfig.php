<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

final class RabbitMqConfig
{
    public function __construct(
        public readonly string $host,
        public readonly int $port,
        public readonly string $user,
        public readonly string $password,
        public readonly string $exchange,
        public readonly string $queue,
        public readonly string $retryExchange,
        public readonly string $requeueExchange,
        public readonly string $dlxExchange,
        public readonly string $dlqQueue,
    ) {
    }

    public function retryQueue(int $attempt): string
    {
        return $this->retryExchange . '.' . $attempt;
    }
}
