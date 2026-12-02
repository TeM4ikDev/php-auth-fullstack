<?php

declare(strict_types=1);

namespace App\Dto\Payment;

final readonly class PaymentIntentDto
{
    public function __construct(
        public string $id,
        public string $clientSecret,
    ) {}
}
