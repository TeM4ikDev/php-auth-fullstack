<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Stock\StockResponseDto;
use App\Enums\EventType;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use DateTimeImmutable;
use RuntimeException;

final class ReserveStockService
{
    private const RESERVATION_TTL_MINUTES = 30;

    public function __construct(
        private readonly StockRepositoryInterface $stock,
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
    ) {
    }

    public function execute(string $orderId, int $storeId, array $items): void
    {
        if ($items === []) {
            return;
        }

        $this->transactionManager->transaction(function () use ($orderId, $storeId, $items): void {
            $productIds = array_map(static fn (array $item): int => $item['productId'], $items);
            sort($productIds);

            $storeIdsByProductId = $this->products->getStoreIdsByIds($productIds);

            foreach ($productIds as $productId) {
                if (!isset($storeIdsByProductId[$productId]) || $storeIdsByProductId[$productId] !== $storeId) {
                    throw new RuntimeException('Order contains products from a different store.');
                }
            }

            $stockRows = $this->stock->lockForUpdateByProductIds($storeId, $productIds);
            $stockByProductId = [];
            $availableByProductId = [];

            foreach ($stockRows as $row) {
                $stockByProductId[$row->productId] = $row;
                $availableByProductId[$row->productId] = StockMath::available($row->quantity, $row->reserved);
            }

            $requestedByProductId = [];

            foreach ($items as $item) {
                $requestedByProductId[$item['productId']] = $item['quantity'];
            }

            $shortages = StockMath::findShortages($availableByProductId, $requestedByProductId);

            if ($shortages !== []) {
                $this->outbox->record(new OutboxEventDto(EventType::StockReservationFailed, [
                    'orderId' => $orderId,
                    'storeId' => $storeId,
                    'reason' => 'insufficient_stock',
                    'shortages' => array_map(
                        static fn (int $productId, array $shortage): array => ['productId' => $productId, ...$shortage],
                        array_keys($shortages),
                        array_values($shortages),
                    ),
                ]));

                return;
            }

            $expiresAt = (new DateTimeImmutable('+' . self::RESERVATION_TTL_MINUTES . ' minutes'))->format('Y-m-d H:i:s');
            $now = date('Y-m-d H:i:s');
            $reservationRows = [];

            foreach ($items as $item) {
                $productId = $item['productId'];
                $quantity = $item['quantity'];
                $stockRow = $stockByProductId[$productId];

                $this->stock->adjustReserved($storeId, $productId, $quantity);

                $reservationRows[] = [
                    'order_id' => $orderId,
                    'product_id' => $productId,
                    'store_id' => $storeId,
                    'quantity' => $quantity,
                    'status' => 'reserved',
                    'expires_at' => $expiresAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $this->outbox->record(OutboxEventDto::stockChanged(new StockResponseDto(
                    $productId,
                    $storeId,
                    $stockRow->quantity,
                    $stockRow->reserved + $quantity,
                )));
            }

            $this->stock->createReservations($reservationRows);

            $this->outbox->record(new OutboxEventDto(EventType::StockReserved, [
                'orderId' => $orderId,
                'storeId' => $storeId,
                'items' => $items,
                'expiresAt' => $expiresAt,
            ]));
        });
    }
}
