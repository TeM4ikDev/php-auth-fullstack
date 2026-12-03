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
use App\Enums\RefundStatus;
use App\Models\Order;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

final class OrderRepository implements OrderRepositoryInterface
{
    private const RELATIONS = ['items', 'history'];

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

        return OrderResponseDto::fromModel($order->load(self::RELATIONS));
    }

    public function getById(string $id): ?OrderResponseDto
    {
        $order = Order::query()->with(self::RELATIONS)->whereKey($id)->first();

        return $order !== null ? OrderResponseDto::fromModel($order) : null;
    }

    public function lockById(string $id): ?OrderResponseDto
    {
        $order = Order::query()->with(self::RELATIONS)->whereKey($id)->lockForUpdate()->first();

        return $order !== null ? OrderResponseDto::fromModel($order) : null;
    }

    public function lockByPaymentIntentId(string $paymentIntentId): ?OrderResponseDto
    {
        $order = Order::query()->with(self::RELATIONS)->where('payment_intent_id', $paymentIntentId)->lockForUpdate()->first();

        return $order !== null ? OrderResponseDto::fromModel($order) : null;
    }

    public function findByIdempotencyKey(int $userId, string $key): ?OrderResponseDto
    {
        $order = Order::query()->with(self::RELATIONS)->where('user_id', $userId)->where('idempotency_key', $key)->first();

        return $order !== null ? OrderResponseDto::fromModel($order) : null;
    }

    public function getList(OrderFiltersDto $filters): PaginatedResponseDto
    {
        $query = Order::query()->with(self::RELATIONS);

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

    public function setTrackingNumber(string $id, string $trackingNumber): void
    {
        $this->update($id, ['tracking_number' => $trackingNumber]);
    }

    public function markRefundPending(string $id): void
    {
        $this->update($id, ['refund_status' => RefundStatus::Pending->value]);
    }

    public function markRefunded(string $id): void
    {
        $this->update($id, ['refund_status' => RefundStatus::Refunded->value, 'refunded_at' => now()]);
    }

    public function getPendingRefundIds(int $limit): array
    {
        return Order::query()
            ->where('refund_status', RefundStatus::Pending->value)
            ->orderBy('updated_at')
            ->limit($limit)
            ->pluck('id')
            ->all();
    }

    public function getDueDeliveryIds(DateTimeInterface $idleSince, int $limit): array
    {
        return Order::query()
            ->whereIn('status', [OrderStatus::Confirmed->value, OrderStatus::Shipped->value])
            ->whereDoesntHave('history', static function (Builder $query) use ($idleSince): void {
                $query->where('occurred_at', '>', $idleSince->format(DateTimeInterface::ATOM));
            })
            ->orderBy('updated_at')
            ->limit($limit)
            ->pluck('id')
            ->all();
    }

    private function update(string $id, array $values): void
    {
        Order::query()->whereKey($id)->update($values);
    }
}
