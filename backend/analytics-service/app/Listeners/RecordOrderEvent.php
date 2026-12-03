<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderEventReceived;
use App\Repositories\Interfaces\OrderEventRepositoryInterface;

final class RecordOrderEvent
{
    public function __construct(private readonly OrderEventRepositoryInterface $orderEvents) {}

    public function handle(OrderEventReceived $event): void
    {
        $this->orderEvents->save($event->order);
    }
}
