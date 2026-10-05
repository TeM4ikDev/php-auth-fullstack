<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use Illuminate\Contracts\Cache\Repository as CacheRepository;

/**
 * Тег на (стор, тип данных), не на отдельную запись: Laravel сбрасывает ПО ИМЕНИ тега —
 * tags(['store:1','categories'])->flush() увёл бы и 'categories' другого стора, если бы тег был
 * общим. Поэтому тег строго "store:{id}:categories" / "store:{id}:products" — сам себе scope.
 */
final class CatalogCache
{
    private const TREE_TTL_SECONDS = 3600;

    private const LISTING_TTL_SECONDS = 300;

    private const PRODUCT_TTL_SECONDS = 900;

    public function __construct(private readonly CacheRepository $cache)
    {
    }

    public function rememberTree(int $storeId, callable $resolver): mixed
    {
        return $this->cache->tags([$this->categoriesTag($storeId)])
            ->remember("catalog:tree:{$storeId}", self::TREE_TTL_SECONDS, $resolver);
    }

    public function rememberProductListing(int $storeId, string $cacheKey, callable $resolver): mixed
    {
        return $this->cache->tags([$this->productsTag($storeId)])
            ->remember("catalog:products:{$storeId}:{$cacheKey}", self::LISTING_TTL_SECONDS, $resolver);
    }

    public function rememberProduct(int $storeId, string $idOrSlug, callable $resolver): mixed
    {
        return $this->cache->tags([$this->productsTag($storeId)])
            ->remember("catalog:product:{$storeId}:{$idOrSlug}", self::PRODUCT_TTL_SECONDS, $resolver);
    }

    public function invalidateCategories(int $storeId): void
    {
        $this->cache->tags([$this->categoriesTag($storeId)])->flush();
    }

    public function invalidateProducts(int $storeId): void
    {
        $this->cache->tags([$this->productsTag($storeId)])->flush();
    }

    private function categoriesTag(int $storeId): string
    {
        return "store:{$storeId}:categories";
    }

    private function productsTag(int $storeId): string
    {
        return "store:{$storeId}:products";
    }
}
