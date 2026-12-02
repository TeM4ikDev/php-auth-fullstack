<?php

declare(strict_types=1);

namespace App\Services\Saga;

use App\Dto\Payment\PaymentWebhookDto;
use App\Enums\OrderStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;

final class RecordPaymentFailureService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function execute(PaymentWebhookDto $webhook): void
    {
        $this->transactionManager->transaction(function () use ($webhook): void {
            $order = $this->orders->lockByPaymentIntentId($webhook->paymentIntentId);

            if ($order === null || $order->status !== OrderStatus::PaymentPending) {
                return;
            }

            $this->orders->setFailureReason($order->id, $webhook->failureMessage ?? 'Payment was declined.');
        });
    }
}
