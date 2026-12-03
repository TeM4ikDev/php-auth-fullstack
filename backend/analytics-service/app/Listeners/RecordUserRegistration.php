<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\UserRegisteredEvent;
use App\Repositories\Interfaces\RegistrationRepositoryInterface;

final class RecordUserRegistration
{
    public function __construct(private readonly RegistrationRepositoryInterface $registrations) {}

    public function handle(UserRegisteredEvent $event): void
    {
        $this->registrations->save($event->registration);
    }
}
