<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Ingest\OrderEventDto;

final readonly class OrderEventReceived
{
    public function __construct(public OrderEventDto $order) {}
}
