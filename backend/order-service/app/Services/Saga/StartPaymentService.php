<?php

declare(strict_types=1);

namespace App\Services\Saga;

use App\Dto\Payment\PaymentIntentRequestDto;
use App\Enums\OrderStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Services\Payment\AbandonPaymentService;
use App\Services\Payment\PaymentGatewayInterface;

final class StartPaymentService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly PaymentGatewayInterface $gateway,
        private readonly AbandonPaymentService $abandonPayment,
    ) {}

    public function execute(string $orderId): void
    {
        $order = $this->orders->getById($orderId);

        if ($order === null || $order->status !== OrderStatus::StockReserved) {
            return;
        }

        $intent = $this->gateway->createIntent(new PaymentIntentRequestDto($order->id, $order->totalMinor, $order->currency));

        $abandoned = $this->transactionManager->transaction(function () use ($orderId, $intent): bool {
            $current = $this->orders->lockById($orderId);

            if ($current === null || $current->status->isAbandoned()) {
                return true;
            }

            if ($current->status === OrderStatus::StockReserved) {
                $this->orders->startPayment($orderId, $intent);
            }

            return false;
        });

        if ($abandoned === true) {
            $this->abandonPayment->execute($intent->id);
        }
    }
}
