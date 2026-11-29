<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Dto\Exception\InvalidPayloadException;
use App\Dto\IncomingEventDto;
use App\Service\EventFailureService;
use Throwable;

final class EventDispatcher
{
    public function __construct(
        private readonly array $handlers,
        private readonly EventFailureService $failures,
    ) {}

    public function types(): array
    {
        return array_keys($this->handlers);
    }

    public function dispatch(IncomingEventDto $event): void
    {
        $handler = $this->handlers[$event->type] ?? null;

        if ($handler === null) {
            return;
        }

        try {
            $handler->handle($event);
        } catch (InvalidPayloadException $e) {
            $this->failures->bury($event, $e);
        } catch (Throwable $e) {
            $this->failures->retry($event, $e);
        }
    }
}
