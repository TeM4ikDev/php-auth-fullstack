<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Exceptions\ProductImageNotFoundException;
use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductImageRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;
use App\Services\Media\ProductImageStorage;

final class DeleteProductImageService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductImageRepositoryInterface $images,
        private readonly CatalogCache $cache,
        private readonly ProductImageStorage $storage,
    ) {}

    public function execute(int $storeId, int $productId, int $imageId): void
    {
        if ($this->products->getById($storeId, $productId) === null) {
            throw new ProductNotFoundException;
        }

        $objectKey = $this->images->findObjectKey($productId, $imageId);

        if ($objectKey === null) {
            throw new ProductImageNotFoundException;
        }

        $this->storage->delete([$objectKey]);
        $this->images->delete($imageId);

        $this->cache->products($storeId)->flush();
    }
}
