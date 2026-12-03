<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Dto\Outbox\OutboxEventDto;
use App\Enums\RefundStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use Psr\Log\LoggerInterface;
use Throwable;

final class RefundOrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly PaymentGatewayInterface $gateway,
        private readonly LoggerInterface $logger,
    ) {}

    public function execute(string $orderId): bool
    {
        $order = $this->orders->getById($orderId);

        if ($order === null || $order->refundStatus !== RefundStatus::Pending || $order->paymentIntentId === null) {
            return false;
        }

        try {
            $this->gateway->refund($order->paymentIntentId);
        } catch (Throwable $e) {
            $this->logger->error('A refund failed and will be retried.', ['orderId' => $orderId, 'error' => $e->getMessage()]);

            return false;
        }

        return $this->transactionManager->transaction(function () use ($orderId): bool {
            $current = $this->orders->lockById($orderId);

            if ($current === null || $current->refundStatus !== RefundStatus::Pending) {
                return false;
            }

            $this->orders->markRefunded($orderId);
            $this->outbox->record(OutboxEventDto::orderRefunded($current));

            return true;
        });
    }
}
