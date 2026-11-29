<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Dto\IncomingEventDto;

interface EventHandlerInterface
{
    public function handle(IncomingEventDto $event): void;
}
