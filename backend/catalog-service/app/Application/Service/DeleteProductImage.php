<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Exception\ProductImageNotFoundException;
use App\Domain\Exception\ProductNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Domain\Storage\MediaStorageInterface;

final class DeleteProductImage
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly MediaStorageInterface $storage,
    ) {
    }

    public function handle(int $storeId, int $productId, int $imageId): void
    {
        if ($this->repository->findOneBy(Entity::Product, [['id', '=', $productId], ['store_id', '=', $storeId]]) === null) {
            throw new ProductNotFoundException();
        }

        $image = $this->repository->findOneBy(Entity::ProductImage, [['id', '=', $imageId], ['product_id', '=', $productId]]);

        if ($image === null) {
            throw new ProductImageNotFoundException();
        }

        $this->storage->delete($image['object_key']);
        $this->repository->delete(Entity::ProductImage, $imageId);
    }
}
