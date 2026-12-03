<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Dto\Order\CreateOrderDto;
use App\Dto\Order\NewOrderHistoryEntryDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Enums\OrderStage;
use App\Exceptions\OrderNotFoundException;
use App\Exceptions\RequestInProgressException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\IdempotencyKeyRepositoryInterface;
use App\Repositories\Interfaces\OrderHistoryRepositoryInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use Throwable;

final class CreateOrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly IdempotencyKeyRepositoryInterface $keys,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly OrderHistoryRepositoryInterface $history,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OrderDraftBuilder $drafts,
        private readonly OrderAccessPolicy $policy,
    ) {}

    public function execute(CreateOrderDto $data): OrderResponseDto
    {
        $this->policy->assertCanCreate($data->customer);

        $userId = $data->customer->userId;

        if (! $this->keys->claim($userId, $data->idempotencyKey)) {
            return $this->replay($data);
        }

        try {
            $order = $this->orders->findByIdempotencyKey($userId, $data->idempotencyKey) ?? $this->place($data);
        } catch (Throwable $e) {
            $this->keys->forget($userId, $data->idempotencyKey);

            throw $e;
        }

        $this->keys->remember($userId, $data->idempotencyKey, $order->id);

        return $order;
    }

    private function replay(CreateOrderDto $data): OrderResponseDto
    {
        $userId = $data->customer->userId;
        $orderId = $this->keys->getOrderId($userId, $data->idempotencyKey);

        $order = $orderId !== null
            ? $this->orders->getById($orderId)
            : $this->orders->findByIdempotencyKey($userId, $data->idempotencyKey);

        return $order ?? throw new RequestInProgressException;
    }

    private function place(CreateOrderDto $data): OrderResponseDto
    {
        $draft = $this->drafts->build($data);

        return $this->transactionManager->transaction(function () use ($draft): OrderResponseDto {
            $order = $this->orders->create($draft);
            $this->history->add(new NewOrderHistoryEntryDto($order->id, OrderStage::Placed));
            $this->outbox->record(OutboxEventDto::orderCreated($order));

            return $this->orders->getById($order->id) ?? throw new OrderNotFoundException;
        });
    }
}
