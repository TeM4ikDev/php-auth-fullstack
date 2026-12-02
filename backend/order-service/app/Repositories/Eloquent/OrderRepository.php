<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Order\NewOrderDto;
use App\Dto\Order\NewOrderItemDto;
use App\Dto\Order\OrderFiltersDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\PaginatedResponseDto;
use App\Dto\Payment\PaymentIntentDto;
use App\Enums\CloseReason;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use DateTimeInterface;

final class OrderRepository implements OrderRepositoryInterface
{
    public function create(NewOrderDto $data): OrderResponseDto
    {
        $order = Order::create([
            'user_id' => $data->customer->userId,
            'user_email' => $data->customer->email,
            'store_id' => $data->storeId,
            'status' => OrderStatus::Created->value,
            'total_minor' => $data->totalMinor(),
            'currency' => $data->currency,
            'idempotency_key' => $data->idempotencyKey,
        ]);

        $order->items()->createMany(array_map(static fn (NewOrderItemDto $item): array => $item->toArray(), $data->items));

        return OrderResponseDto::fromModel($order->load('items'));
    }

    public function getById(string $id): ?OrderResponseDto
    {
        $order = Order::query()->with('items')->whereKey($id)->first();

        return $order !== null ? OrderResponseDto::fromModel($order) : null;
    }

    public function lockById(string $id): ?OrderResponseDto
    {
        $order = Order::query()->with('items')->whereKey($id)->lockForUpdate()->first();

        return $order !== null ? OrderResponseDto::fromModel($order) : null;
    }

    public function lockByPaymentIntentId(string $paymentIntentId): ?OrderResponseDto
    {
        $order = Order::query()->with('items')->where('payment_intent_id', $paymentIntentId)->lockForUpdate()->first();

        return $order !== null ? OrderResponseDto::fromModel($order) : null;
    }

    public function findByIdempotencyKey(int $userId, string $key): ?OrderResponseDto
    {
        $order = Order::query()->with('items')->where('user_id', $userId)->where('idempotency_key', $key)->first();

        return $order !== null ? OrderResponseDto::fromModel($order) : null;
    }

    public function getList(OrderFiltersDto $filters): PaginatedResponseDto
    {
        $query = Order::query()->with('items');

        if ($filters->userId !== null) {
            $query->where('user_id', $filters->userId);
        }

        if ($filters->status !== null) {
            $query->where('status', $filters->status->value);
        }

        $paginator = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($filters->perPage, ['*'], 'page', $filters->page);

        return PaginatedResponseDto::fromPaginator($paginator, OrderResponseDto::fromModel(...));
    }

    public function setStatus(string $id, OrderStatus $status): void
    {
        $this->update($id, ['status' => $status->value]);
    }

    public function close(string $id, OrderStatus $status, CloseReason $reason): void
    {
        $this->update($id, ['status' => $status->value, 'failure_reason' => $reason->value, 'client_secret' => null]);
    }

    public function markStockReserved(string $id, DateTimeInterface $paymentExpiresAt): void
    {
        $this->update($id, ['status' => OrderStatus::StockReserved->value, 'payment_expires_at' => $paymentExpiresAt]);
    }

    public function startPayment(string $id, PaymentIntentDto $intent): void
    {
        $this->update($id, [
            'status' => OrderStatus::PaymentPending->value,
            'payment_intent_id' => $intent->id,
            'client_secret' => $intent->clientSecret,
        ]);
    }

    public function setFailureReason(string $id, string $reason): void
    {
        $this->update($id, ['failure_reason' => mb_substr($reason, 0, 500)]);
    }

    public function getOverduePaymentIds(int $limit): array
    {
        return Order::query()
            ->whereIn('status', [OrderStatus::StockReserved->value, OrderStatus::PaymentPending->value])
            ->where('payment_expires_at', '<=', now())
            ->orderBy('payment_expires_at')
            ->limit($limit)
            ->pluck('id')
            ->all();
    }

    public function getUnansweredIds(DateTimeInterface $createdBefore, int $limit): array
    {
        return Order::query()
            ->where('status', OrderStatus::Created->value)
            ->where('created_at', '<=', $createdBefore)
            ->orderBy('created_at')
            ->limit($limit)
            ->pluck('id')
            ->all();
    }

    private function update(string $id, array $values): void
    {
        Order::query()->whereKey($id)->update($values);
    }
}
