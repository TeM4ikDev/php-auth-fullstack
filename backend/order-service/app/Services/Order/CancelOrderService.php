<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Dto\Order\CloseOrderDto;
use App\Dto\Order\OrderRequestDto;
use App\Dto\Order\OrderResponseDto;
use App\Enums\CloseReason;
use App\Enums\OrderStatus;
use App\Exceptions\OrderNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Services\Payment\AbandonPaymentService;
use App\Services\Payment\RefundOrderService;

final class CancelOrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OrderAccessPolicy $policy,
        private readonly CloseOrderService $closeOrder,
        private readonly AbandonPaymentService $abandonPayment,
        private readonly RefundOrderService $refund,
    ) {}

    public function execute(OrderRequestDto $data): OrderResponseDto
    {
        $cancelled = $this->transactionManager->transaction(function () use ($data): OrderResponseDto {
            $order = $this->orders->lockById($data->orderId) ?? throw new OrderNotFoundException;

            $this->policy->assertCanCancel($data->actor, $order);
            $this->closeOrder->execute(new CloseOrderDto($order, OrderStatus::Cancelled, CloseReason::CancelledByUser));

            return $order;
        });

        if ($cancelled->status->isPaid()) {
            $this->refund->execute($cancelled->id);
        } else {
            $this->abandonPayment->execute($cancelled->paymentIntentId);
        }

        $order = $this->orders->getById($data->orderId) ?? throw new OrderNotFoundException;

        return $this->policy->present($data->actor, $order);
    }
}
