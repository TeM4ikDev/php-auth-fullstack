<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\StoreDto;
use App\Domain\Entity;
use App\Domain\Exception\DuplicateKeyException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class CreateStore
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(string $name, string $slug, string $currency): StoreDto
    {
        if ($this->repository->findOneBy(Entity::Store, [['slug', '=', $slug]]) !== null) {
            throw new DuplicateKeyException(sprintf('Store slug "%s" is already taken.', $slug));
        }

        $now = date('Y-m-d H:i:s');

        $id = $this->repository->insert(Entity::Store, [
            'name' => $name,
            'slug' => $slug,
            'currency' => $currency,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return StoreDto::fromRow($this->repository->find(Entity::Store, $id));
    }
}
