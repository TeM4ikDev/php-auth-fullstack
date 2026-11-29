<?php

declare(strict_types=1);

namespace App\Messaging;

interface EventPublisherInterface
{
    public function publish(string $routingKey, array $payload): void;
}
