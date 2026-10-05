<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\StoreDto;
use App\Domain\Entity;
use App\Domain\Exception\StoreNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class UpdateStore
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(int $storeId, string $name, string $status): StoreDto
    {
        if ($this->repository->find(Entity::Store, $storeId) === null) {
            throw new StoreNotFoundException();
        }

        $this->repository->update(Entity::Store, $storeId, [
            'name' => $name,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return StoreDto::fromRow($this->repository->find(Entity::Store, $storeId));
    }
}
