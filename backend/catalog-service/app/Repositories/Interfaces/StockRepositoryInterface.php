<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Stock\StockResponseDto;

interface StockRepositoryInterface
{
    public function getByProductId(int $storeId, int $productId): ?StockResponseDto;

    /**
     * @param list<int> $productIds
     * @return list<StockResponseDto> заблокированы FOR UPDATE, упорядочены по product_id ASC
     */
    public function lockForUpdateByProductIds(int $storeId, array $productIds): array;

    public function setQuantity(int $storeId, int $productId, int $quantity): StockResponseDto;

    /** $delta может быть отрицательным; reserved не уходит ниже 0. Блокирует строку FOR UPDATE. Null, если строки stock нет. */
    public function adjustReserved(int $storeId, int $productId, int $delta): ?StockResponseDto;

    /** @param list<array{order_id: string, product_id: int, store_id: int, quantity: int, status: string, expires_at: string, created_at: string, updated_at: string}> $rows */
    public function createReservations(array $rows): void;

    /** @return list<array{id: int, order_id: string, product_id: int, store_id: int, quantity: int}> заблокированы FOR UPDATE, упорядочены по product_id ASC */
    public function lockReservationsByOrderId(string $orderId): array;

    /** @return list<array{id: int, order_id: string, product_id: int, store_id: int, quantity: int}> заблокированы FOR UPDATE, упорядочены по product_id ASC */
    public function lockExpiredReservations(): array;

    public function markReservationStatus(int $reservationId, string $status): void;
}
