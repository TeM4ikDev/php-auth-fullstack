<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Enums\OrderStage;

final readonly class NewOrderHistoryEntryDto
{
    public function __construct(
        public string $orderId,
        public OrderStage $stage,
        public ?string $note = null,
    ) {}
}
