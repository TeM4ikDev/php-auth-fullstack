<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Illuminate\Cache\TaggedCache;
use Illuminate\Support\Facades\Cache;

final class CatalogCache
{
    public function products(int $storeId): TaggedCache
    {
        return Cache::tags(["store:{$storeId}:products"]);
    }

    public function categories(int $storeId): TaggedCache
    {
        return Cache::tags(["store:{$storeId}:categories"]);
    }
}
