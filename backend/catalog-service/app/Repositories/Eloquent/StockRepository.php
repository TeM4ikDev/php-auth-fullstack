<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Stock\StockResponseDto;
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

    public function setQuantity(int $storeId, int $productId, int $quantity): StockResponseDto
    {
        $stock = Stock::query()->where('store_id', $storeId)->where('product_id', $productId)->lockForUpdate()->first();

        if ($stock === null) {
            $stock = Stock::create(['product_id' => $productId, 'store_id' => $storeId, 'quantity' => $quantity, 'reserved' => 0]);

            return StockResponseDto::fromModel($stock);
        }

        $stock->update(['quantity' => $quantity]);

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

    public function createReservations(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        StockReservation::query()->insert($rows);
    }

    public function lockReservationsByOrderId(string $orderId): array
    {
        return StockReservation::query()
            ->where('order_id', $orderId)
            ->where('status', 'reserved')
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->map($this->toReservationRow(...))
            ->all();
    }

    public function lockExpiredReservations(): array
    {
        return StockReservation::query()
            ->where('status', 'reserved')
            ->where('expires_at', '<', now())
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->map($this->toReservationRow(...))
            ->all();
    }

    public function markReservationStatus(int $reservationId, string $status): void
    {
        StockReservation::query()->where('id', $reservationId)->update(['status' => $status]);
    }

    /** @return array{id: int, order_id: string, product_id: int, store_id: int, quantity: int} */
    private function toReservationRow(StockReservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'order_id' => $reservation->order_id,
            'product_id' => $reservation->product_id,
            'store_id' => $reservation->store_id,
            'quantity' => $reservation->quantity,
        ];
    }
}
