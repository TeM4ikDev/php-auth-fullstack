<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

final class AmqpMessageFactory
{
    public function __construct(private readonly array $properties) {}

    public function create(string $body, array $headers): AMQPMessage
    {
        return new AMQPMessage($body, $this->properties + ['application_headers' => new AMQPTable($headers)]);
    }
}
