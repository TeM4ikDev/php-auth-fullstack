<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\CreateNotificationDto;
use App\Dto\IncomingEventDto;

interface NotificationProcessorInterface
{
    public function process(CreateNotificationDto $dto, IncomingEventDto $event): void;
}
