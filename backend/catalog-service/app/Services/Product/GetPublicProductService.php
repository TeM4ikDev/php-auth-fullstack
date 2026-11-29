<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductResponseDto;
use App\Enums\ProductStatus;
use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;
use App\Services\Store\PublicStoreGuard;

final class GetPublicProductService
{
    private const CACHE_TTL_SECONDS = 900;

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CatalogCache $cache,
        private readonly PublicStoreGuard $stores,
    ) {}

    public function execute(int $storeId, string $idOrSlug): ProductResponseDto
    {
        $this->stores->assertVisible($storeId);

        return $this->cache->products($storeId)->remember(
            "catalog:product:{$storeId}:{$idOrSlug}",
            self::CACHE_TTL_SECONDS,
            fn (): ProductResponseDto => $this->findActive($storeId, $idOrSlug),
        );
    }

    private function findActive(int $storeId, string $idOrSlug): ProductResponseDto
    {
        $product = $this->products->getByIdOrSlug($storeId, $idOrSlug);

        if ($product === null || $product->status !== ProductStatus::Active->value) {
            throw new ProductNotFoundException;
        }

        return $product;
    }
}
