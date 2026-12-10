<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Ingest\UserRegistrationDto;
use App\Events\UserRegisteredEvent;
use App\Repositories\Interfaces\RegistrationRepositoryInterface;
use DateTimeImmutable;

final class RecordUserRegistration
{
    public function __construct(private readonly RegistrationRepositoryInterface $registrations) {}

    public function handle(UserRegisteredEvent $event): void
    {
        $this->registrations->save(new UserRegistrationDto(
            $event->eventId,
            $event->userId,
            new DateTimeImmutable($event->occurredAt),
        ));
    }
}
