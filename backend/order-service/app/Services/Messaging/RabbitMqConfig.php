<?php

declare(strict_types=1);

namespace App\Services\Messaging;

final readonly class RabbitMqConfig
{
    public function __construct(
        public string $host,
        public int $port,
        public string $user,
        public string $password,
        public string $exchange,
        public string $queue,
        public string $retryExchange,
        public string $requeueExchange,
        public string $dlxExchange,
        public string $dlqQueue,
    ) {}

    public function retryQueue(int $attempt): string
    {
        return $this->retryExchange.'.'.$attempt;
    }
}
