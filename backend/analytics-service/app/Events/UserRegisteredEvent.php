<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Ingest\UserRegistrationDto;

final readonly class UserRegisteredEvent
{
    public function __construct(public UserRegistrationDto $registration) {}
}
