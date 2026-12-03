<?php

declare(strict_types=1);

namespace App\Dto\Delivery;

use App\Dto\Auth\ActorDto;

final readonly class ManualDeliveryDto
{
    public function __construct(
        public ActorDto $actor,
        public AdvanceDeliveryDto $advance,
    ) {}
}
