<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Stock\NewStockReservationDto;
use App\Dto\Stock\SetStockDto;
use App\Dto\Stock\StockReservationResponseDto;
use App\Dto\Stock\StockResponseDto;
use App\Enums\ReservationStatus;
use App\Models\ReleasedOrder;
use App\Models\Stock;
use App\Models\StockReservation;
use App\Repositories\Interfaces\StockRepositoryInterface;

final class StockRepository implements StockRepositoryInterface
{
    public function getByProductId(int $storeId, int $productId): ?StockResponseDto
    {
        $stock = Stock::query()->where('store_id', $storeId)->where('product_id', $productId)->first();

        return $stock !== null ? StockResponseDto::fromModel($stock) : null;
    }

    public function getByProductIds(array $productIds): array
    {
        return Stock::query()
            ->whereIn('product_id', $productIds)
            ->orderBy('product_id')
            ->get()
            ->map(StockResponseDto::fromModel(...))
            ->all();
    }

    public function lockForUpdateByProductIds(int $storeId, array $productIds): array
    {
        return Stock::query()
            ->where('store_id', $storeId)
            ->whereIn('product_id', $productIds)
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->map(StockResponseDto::fromModel(...))
            ->all();
    }

    public function setQuantity(SetStockDto $data): StockResponseDto
    {
        $stock = Stock::query()->where('store_id', $data->storeId)->where('product_id', $data->productId)->lockForUpdate()->first();

        if ($stock === null) {
            $stock = Stock::create([
                'product_id' => $data->productId,
                'store_id' => $data->storeId,
                'quantity' => $data->quantity,
                'reserved' => 0,
            ]);

            return StockResponseDto::fromModel($stock);
        }

        $stock->update(['quantity' => $data->quantity]);

        return StockResponseDto::fromModel($stock->refresh());
    }

    public function adjustReserved(int $storeId, int $productId, int $delta): ?StockResponseDto
    {
        $stock = Stock::query()->where('store_id', $storeId)->where('product_id', $productId)->lockForUpdate()->first();

        if ($stock === null) {
            return null;
        }

        $stock->update(['reserved' => max(0, $stock->reserved + $delta)]);

        return StockResponseDto::fromModel($stock);
    }

    public function consumeReserved(int $storeId, int $productId, int $quantity): ?StockResponseDto
    {
        $stock = Stock::query()->where('store_id', $storeId)->where('product_id', $productId)->lockForUpdate()->first();

        if ($stock === null) {
            return null;
        }

        $stock->update(['quantity' => $stock->quantity - $quantity, 'reserved' => $stock->reserved - $quantity]);

        return StockResponseDto::fromModel($stock);
    }

    public function hasCommittedReservations(string $orderId): bool
    {
        return StockReservation::query()
            ->where('order_id', $orderId)
            ->where('status', ReservationStatus::Committed->value)
            ->exists();
    }

    public function markOrderReleased(string $orderId): void
    {
        ReleasedOrder::query()->insertOrIgnore(['order_id' => $orderId, 'released_at' => now()]);
    }

    public function isOrderReleased(string $orderId): bool
    {
        return ReleasedOrder::query()->whereKey($orderId)->exists();
    }

    public function createReservations(array $reservations): void
    {
        if ($reservations === []) {
            return;
        }

        $now = now();

        StockReservation::query()->insert(array_map(
            static fn (NewStockReservationDto $reservation): array => $reservation->toArray() + [
                'status' => ReservationStatus::Reserved->value,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $reservations,
        ));
    }

    public function lockReservationsByOrderId(string $orderId): array
    {
        return StockReservation::query()
            ->where('order_id', $orderId)
            ->where('status', ReservationStatus::Reserved->value)
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->map(StockReservationResponseDto::fromModel(...))
            ->all();
    }

    public function lockExpiredReservationsByOrderId(string $orderId): array
    {
        return StockReservation::query()
            ->where('order_id', $orderId)
            ->where('status', ReservationStatus::Expired->value)
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->map(StockReservationResponseDto::fromModel(...))
            ->all();
    }

    public function consumeQuantity(int $storeId, int $productId, int $quantity): ?StockResponseDto
    {
        $stock = Stock::query()->where('store_id', $storeId)->where('product_id', $productId)->lockForUpdate()->first();

        if ($stock === null) {
            return null;
        }

        $stock->update(['quantity' => $stock->quantity - $quantity]);

        return StockResponseDto::fromModel($stock);
    }

    public function lockCommittedReservations(string $orderId): array
    {
        return StockReservation::query()
            ->where('order_id', $orderId)
            ->where('status', ReservationStatus::Committed->value)
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->map(StockReservationResponseDto::fromModel(...))
            ->all();
    }

    public function returnQuantity(int $storeId, int $productId, int $quantity): ?StockResponseDto
    {
        $stock = Stock::query()->where('store_id', $storeId)->where('product_id', $productId)->lockForUpdate()->first();

        if ($stock === null) {
            return null;
        }

        $stock->update(['quantity' => $stock->quantity + $quantity]);

        return StockResponseDto::fromModel($stock);
    }

    public function lockExpiredReservations(): array
    {
        return StockReservation::query()
            ->where('status', ReservationStatus::Reserved->value)
            ->where('expires_at', '<', now())
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->map(StockReservationResponseDto::fromModel(...))
            ->all();
    }

    public function markReservationStatus(int $reservationId, ReservationStatus $status): void
    {
        StockReservation::query()->where('id', $reservationId)->update(['status' => $status->value]);
    }
}
