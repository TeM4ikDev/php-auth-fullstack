<?php

declare(strict_types=1);

namespace App\Services\Payment;

use Psr\Log\LoggerInterface;
use Throwable;

final class AbandonPaymentService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly LoggerInterface $logger,
    ) {}

    public function execute(?string $paymentIntentId): void
    {
        if ($paymentIntentId === null) {
            return;
        }

        try {
            $this->gateway->cancelIntent($paymentIntentId);
        } catch (Throwable $e) {
            $this->logger->warning('Could not cancel a payment intent; a later payment will be refunded.', [
                'paymentIntentId' => $paymentIntentId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
