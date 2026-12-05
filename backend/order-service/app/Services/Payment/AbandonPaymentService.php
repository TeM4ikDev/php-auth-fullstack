<?php

declare(strict_types=1);

namespace App\Services\Payment;

use Psr\Log\LoggerInterface;
use Throwable;

final class AbandonPaymentService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly ReconcilePaymentService $reconcile,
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
            $this->logger->warning('Could not cancel a payment intent.', [
                'paymentIntentId' => $paymentIntentId,
                'error' => $e->getMessage(),
            ]);
            $this->returnMoneyIfPaid($paymentIntentId);
        }
    }

    private function returnMoneyIfPaid(string $paymentIntentId): void
    {
        try {
            $this->reconcile->execute($paymentIntentId);
        } catch (Throwable $e) {
            $this->logger->error('Could not check an abandoned payment; its webhook still refunds it.', [
                'paymentIntentId' => $paymentIntentId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
