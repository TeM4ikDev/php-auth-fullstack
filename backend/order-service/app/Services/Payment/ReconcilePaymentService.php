<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Services\Saga\ConfirmPaymentService;

final class ReconcilePaymentService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly ConfirmPaymentService $confirmPayment,
        private readonly RefundOrderService $refund,
    ) {}

    public function execute(string $paymentIntentId): bool
    {
        $paidAt = $this->gateway->succeededAt($paymentIntentId);

        if ($paidAt === null) {
            return false;
        }

        $owedOrderId = $this->confirmPayment->execute($paymentIntentId, $paidAt);

        if ($owedOrderId !== null) {
            $this->refund->execute($owedOrderId);
        }

        return true;
    }
}
