<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\StockDto;
use App\Domain\Entity;
use App\Domain\Exception\ProductNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class GetStock
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(int $storeId, int $productId): StockDto
    {
        $row = $this->repository->findOneBy(Entity::Stock, [['product_id', '=', $productId], ['store_id', '=', $storeId]]);

        if ($row === null) {
            if ($this->repository->findOneBy(Entity::Product, [['id', '=', $productId], ['store_id', '=', $storeId]]) === null) {
                throw new ProductNotFoundException();
            }

            return new StockDto($productId, $storeId, 0, 0);
        }

        return StockDto::fromRow($row);
    }
}
