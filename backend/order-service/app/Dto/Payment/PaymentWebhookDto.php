<?php

declare(strict_types=1);

namespace App\Dto\Payment;

use DateTimeImmutable;

final readonly class PaymentWebhookDto
{
    public function __construct(
        public string $eventId,
        public string $type,
        public string $paymentIntentId,
        public ?string $failureMessage,
        public DateTimeImmutable $occurredAt,
    ) {}
}
