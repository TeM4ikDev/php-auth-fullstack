<?php

declare(strict_types=1);

namespace App\Dto\Payment;

final readonly class PaymentIntentRequestDto
{
    public function __construct(
        public string $orderId,
        public int $amountMinor,
        public string $currency,
    ) {}
}
