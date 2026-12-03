<?php

declare(strict_types=1);

namespace App\Dto\Delivery;

use App\Enums\OrderStage;

final readonly class AdvanceDeliveryDto
{
    public function __construct(
        public string $orderId,
        public ?OrderStage $expectedStage = null,
        public ?string $note = null,
        public ?string $trackingNumber = null,
    ) {}
}
