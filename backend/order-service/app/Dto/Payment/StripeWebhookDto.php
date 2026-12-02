<?php

declare(strict_types=1);

namespace App\Dto\Payment;

final readonly class StripeWebhookDto
{
    public function __construct(
        public string $payload,
        public string $signature,
    ) {}
}
