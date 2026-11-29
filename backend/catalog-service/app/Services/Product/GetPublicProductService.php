<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;

final class GetPublicProductService
{
    private const CACHE_TTL_SECONDS = 900;

    public function __construct(private readonly ProductRepositoryInterface $products) {}

    public function execute(int $storeId, string $idOrSlug): ProductResponseDto
    {
        return Cache::tags(["store:{$storeId}:products"])->remember(
            "catalog:product:{$storeId}:{$idOrSlug}",
            self::CACHE_TTL_SECONDS,
            fn (): ProductResponseDto => $this->products->getByIdOrSlug($storeId, $idOrSlug)
                ?? throw new ProductNotFoundException,
        );
    }
}
