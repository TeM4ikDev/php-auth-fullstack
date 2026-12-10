<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Exceptions\ProductImageNotFoundException;
use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ProductImageRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;
use App\Services\Media\ProductImageStorageInterface;
use Psr\Log\LoggerInterface;
use Throwable;

final class DeleteProductImageService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductImageRepositoryInterface $images,
        private readonly CatalogCache $cache,
        private readonly ProductImageStorageInterface $storage,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly ProductChangePublisher $changes,
        private readonly LoggerInterface $logger,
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

        $this->transactionManager->transaction(function () use ($storeId, $productId, $imageId): void {
            $this->images->delete($imageId);
            $this->changes->publishUpdate($storeId, $productId);
        });

        $this->cache->products($storeId)->flush();
        $this->removeObject($objectKey);
    }

    private function removeObject(string $objectKey): void
    {
        try {
            $this->storage->delete([$objectKey]);
        } catch (Throwable $e) {
            $this->logger->warning('A product image object could not be deleted and stays unreferenced.', [
                'objectKey' => $objectKey,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
