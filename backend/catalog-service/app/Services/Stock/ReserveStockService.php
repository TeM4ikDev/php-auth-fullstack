<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Stock\NewStockReservationDto;
use App\Dto\Stock\OrderItemDto;
use App\Dto\Stock\StockResponseDto;
use App\Dto\Stock\StockShortageDto;
use App\Enums\EventType;
use App\Exceptions\InvalidOrderQuantityException;
use App\Exceptions\OrderStoreMismatchException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use App\Services\Cache\CatalogCache;
use DateTimeImmutable;

final class ReserveStockService
{
    private const SHORTAGE_REASON = 'insufficient_stock';

    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly StockShortageFinder $shortageFinder,
        private readonly CatalogCache $cache,
        private readonly ReservationConfig $config,
    ) {}

    public function execute(string $orderId, int $storeId, array $items): void
    {
        if ($items === []) {
            return;
        }

        $items = $this->mergeByProduct($items);

        $this->transactionManager->transaction(function () use ($orderId, $storeId, $items): void {
            if ($this->stock->isOrderReleased($orderId)) {
                return;
            }

            $productIds = array_map(static fn (OrderItemDto $item): int => $item->productId, $items);
            sort($productIds);

            $this->assertProductsBelongToStore($storeId, $productIds);

            $stockByProductId = $this->lockStock($storeId, $productIds);
            $shortages = $this->findShortages($stockByProductId, $items);

            if ($shortages !== []) {
                $this->reportFailure($orderId, $storeId, $shortages);

                return;
            }

            $this->reserve($orderId, $storeId, $items, $stockByProductId);
            $this->transactionManager->afterCommit(fn () => $this->cache->products($storeId)->flush());
        });
    }

    private function mergeByProduct(array $items): array
    {
        $quantities = [];

        foreach ($items as $item) {
            if ($item->quantity < 1) {
                throw new InvalidOrderQuantityException;
            }

            $quantities[$item->productId] = ($quantities[$item->productId] ?? 0) + $item->quantity;
        }

        return array_map(
            static fn (int $productId, int $quantity): OrderItemDto => new OrderItemDto($productId, $quantity),
            array_keys($quantities),
            array_values($quantities),
        );
    }

    private function assertProductsBelongToStore(int $storeId, array $productIds): void
    {
        $storeIdsByProductId = $this->products->getStoreIdsByIds($productIds);

        foreach ($productIds as $productId) {
            if (($storeIdsByProductId[$productId] ?? null) !== $storeId) {
                throw new OrderStoreMismatchException;
            }
        }
    }

    private function lockStock(int $storeId, array $productIds): array
    {
        $stockByProductId = [];

        foreach ($this->stock->lockForUpdateByProductIds($storeId, $productIds) as $stock) {
            $stockByProductId[$stock->productId] = $stock;
        }

        return $stockByProductId;
    }

    private function findShortages(array $stockByProductId, array $items): array
    {
        $requestedByProductId = [];

        foreach ($items as $item) {
            $requestedByProductId[$item->productId] = $item->quantity;
        }

        return $this->shortageFinder->find(
            array_map(static fn (StockResponseDto $stock): int => $stock->available(), $stockByProductId),
            $requestedByProductId,
        );
    }

    private function reportFailure(string $orderId, int $storeId, array $shortages): void
    {
        $this->outbox->record(new OutboxEventDto(EventType::StockReservationFailed, [
            'orderId' => $orderId,
            'storeId' => $storeId,
            'reason' => self::SHORTAGE_REASON,
            'shortages' => array_map(static fn (StockShortageDto $shortage): array => $shortage->toArray(), $shortages),
        ]));
    }

    private function reserve(string $orderId, int $storeId, array $items, array $stockByProductId): void
    {
        $expiresAt = (new DateTimeImmutable('+'.$this->config->ttlMinutes.' minutes'))->format('Y-m-d H:i:s');
        $reservations = [];

        foreach ($items as $item) {
            $stock = $stockByProductId[$item->productId];

            $this->stock->adjustReserved($storeId, $item->productId, $item->quantity);
            $reservations[] = new NewStockReservationDto($orderId, $item->productId, $storeId, $item->quantity, $expiresAt);

            $this->outbox->record(OutboxEventDto::stockChanged(new StockResponseDto(
                $item->productId,
                $storeId,
                $stock->quantity,
                $stock->reserved + $item->quantity,
            )));
        }

        $this->stock->createReservations($reservations);

        $this->outbox->record(new OutboxEventDto(EventType::StockReserved, [
            'orderId' => $orderId,
            'storeId' => $storeId,
            'items' => array_map(static fn (OrderItemDto $item): array => $item->toArray(), $items),
            'expiresAt' => $expiresAt,
        ]));
    }
}
