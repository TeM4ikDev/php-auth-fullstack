<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Dto\Payment\PaymentIntentDto;
use App\Dto\Payment\PaymentIntentRequestDto;
use App\Dto\Payment\PaymentWebhookDto;
use App\Dto\Payment\StripeWebhookDto;
use DateTimeImmutable;

interface PaymentGatewayInterface
{
    public function createIntent(PaymentIntentRequestDto $request): PaymentIntentDto;

    public function cancelIntent(string $paymentIntentId): void;

    public function succeededAt(string $paymentIntentId): ?DateTimeImmutable;

    public function refund(string $paymentIntentId): void;

    public function parseWebhook(StripeWebhookDto $webhook): PaymentWebhookDto;
}
