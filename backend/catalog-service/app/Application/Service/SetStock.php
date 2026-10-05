<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\StockDto;
use App\Domain\Entity;
use App\Domain\Exception\ProductNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Messaging\OutboxWriter;

/** Прямая установка количества администратором — не резерв, не связана с сагой заказа. */
final class SetStock
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly OutboxWriter $outbox,
    ) {
    }

    public function handle(int $storeId, int $productId, int $quantity): StockDto
    {
        if ($this->repository->findOneBy(Entity::Product, [['id', '=', $productId], ['store_id', '=', $storeId]]) === null) {
            throw new ProductNotFoundException();
        }

        return $this->repository->transaction(function () use ($storeId, $productId, $quantity): StockDto {
            $rows = $this->repository->lockForUpdate(Entity::Stock, [
                ['product_id', '=', $productId], ['store_id', '=', $storeId],
            ]);

            if ($rows === []) {
                $this->repository->insert(Entity::Stock, [
                    'product_id' => $productId,
                    'store_id' => $storeId,
                    'quantity' => $quantity,
                    'reserved' => 0,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $reserved = 0;
            } else {
                $reserved = (int) $rows[0]['reserved'];
                $this->repository->updateBy(Entity::Stock, [
                    ['product_id', '=', $productId], ['store_id', '=', $storeId],
                ], [
                    'quantity' => $quantity,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $dto = new StockDto($productId, $storeId, $quantity, $reserved);

            $this->outbox->append('stock.changed', [
                'productId' => $dto->productId,
                'storeId' => $dto->storeId,
                'quantity' => $dto->quantity,
                'reserved' => $dto->reserved,
                'available' => $dto->available(),
            ]);

            return $dto;
        });
    }
}
