<?php

declare(strict_types=1);

namespace App\Services\Config;

final readonly class DemoDeliveryConfig
{
    public function __construct(
        public bool $enabled,
        public int $stageSeconds,
    ) {}
}
