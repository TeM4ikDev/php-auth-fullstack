<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Dto\IncomingEventDto;

final class OrderConfirmedHandler implements EventHandlerInterface
{
    public function handle(IncomingEventDto $event): void {}
}
