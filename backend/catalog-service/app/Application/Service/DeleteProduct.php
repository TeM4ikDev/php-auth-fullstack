<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Exception\ProductNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Messaging\OutboxWriter;

final class DeleteProduct
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly OutboxWriter $outbox,
    ) {
    }

    public function handle(int $storeId, int $productId): void
    {
        $product = $this->repository->findOneBy(Entity::Product, [
            ['id', '=', $productId], ['store_id', '=', $storeId], ['deleted_at', 'IS', null],
        ]);

        if ($product === null) {
            throw new ProductNotFoundException();
        }

        $this->repository->transaction(function () use ($productId, $storeId): void {
            $this->repository->update(Entity::Product, $productId, [
                'deleted_at' => date('Y-m-d H:i:s'),
            ]);

            $this->outbox->append('product.deleted', ['id' => $productId, 'storeId' => $storeId]);
        });
    }
}
