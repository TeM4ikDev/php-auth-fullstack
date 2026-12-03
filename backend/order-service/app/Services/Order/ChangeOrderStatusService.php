<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Dto\Order\ChangeOrderStatusDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Exceptions\OrderNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;

final class ChangeOrderStatusService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OrderAccessPolicy $policy,
    ) {}

    public function execute(ChangeOrderStatusDto $data): OrderResponseDto
    {
        $this->policy->assertCanChangeStatus($data->actor);

        $this->transactionManager->transaction(function () use ($data): void {
            $order = $this->orders->lockById($data->orderId) ?? throw new OrderNotFoundException;

            if (! $order->status->canTransitionTo($data->status)) {
                throw new InvalidStatusTransitionException($order->status, $data->status);
            }

            $this->orders->setStatus($order->id, $data->status);

            if ($data->status === OrderStatus::Completed) {
                $this->outbox->record(OutboxEventDto::orderCompleted($order));
            }
        });

        $order = $this->orders->getById($data->orderId) ?? throw new OrderNotFoundException;

        return $this->policy->present($data->actor, $order);
    }
}
