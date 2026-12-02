<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Messaging\EventEnvelopeDto;

interface EventPublisherInterface
{
    public function publish(EventEnvelopeDto $envelope): void;
}
