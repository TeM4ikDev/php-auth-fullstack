<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\PriceHistoryRequestDto;
use App\Dto\Product\PriceHistoryResponseDto;
use App\Services\Cache\CatalogCache;

final class GetPriceHistoryService
{
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly GetPublicProductService $products,
        private readonly PriceHistoryBuilder $builder,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(PriceHistoryRequestDto $data): PriceHistoryResponseDto
    {
        $product = $this->products->execute($data->storeId, $data->idOrSlug);

        return $this->cache->products($data->storeId)->remember(
            "catalog:price-history:{$data->storeId}:{$product->id}:{$data->days}",
            self::CACHE_TTL_SECONDS,
            fn (): PriceHistoryResponseDto => $this->builder->build($product, $data->days),
        );
    }
}
