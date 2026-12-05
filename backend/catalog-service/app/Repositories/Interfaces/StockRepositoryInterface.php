<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Stock\SetStockDto;
use App\Dto\Stock\StockResponseDto;
use App\Enums\ReservationStatus;

interface StockRepositoryInterface
{
    public function getByProductId(int $storeId, int $productId): ?StockResponseDto;

    public function getByProductIds(array $productIds): array;

    public function lockForUpdateByProductIds(int $storeId, array $productIds): array;

    public function setQuantity(SetStockDto $data): StockResponseDto;

    public function adjustReserved(int $storeId, int $productId, int $delta): ?StockResponseDto;

    public function consumeReserved(int $storeId, int $productId, int $quantity): ?StockResponseDto;

    public function hasCommittedReservations(string $orderId): bool;

    public function markOrderReleased(string $orderId): void;

    public function isOrderReleased(string $orderId): bool;

    public function createReservations(array $reservations): void;

    public function lockReservationsByOrderId(string $orderId): array;

    public function lockExpiredReservations(): array;

    public function lockCommittedReservations(string $orderId): array;

    public function lockExpiredReservationsByOrderId(string $orderId): array;

    public function consumeQuantity(int $storeId, int $productId, int $quantity): ?StockResponseDto;

    public function returnQuantity(int $storeId, int $productId, int $quantity): ?StockResponseDto;

    public function markReservationStatus(int $reservationId, ReservationStatus $status): void;
}
