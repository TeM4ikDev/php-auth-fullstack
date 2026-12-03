<?php

declare(strict_types=1);

namespace App\Dto\Report;

use App\Enums\EventType;

final readonly class OrderCountDto
{
    public function __construct(
        public string $period,
        public EventType $type,
        public int $count,
    ) {}
}
