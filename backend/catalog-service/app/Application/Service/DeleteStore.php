<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Exception\StoreNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class DeleteStore
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(int $storeId): void
    {
        if ($this->repository->find(Entity::Store, $storeId) === null) {
            throw new StoreNotFoundException();
        }

        // categories/products/attributes/stock и т.д. удаляются каскадом по FK на store_id.
        $this->repository->delete(Entity::Store, $storeId);
    }
}
