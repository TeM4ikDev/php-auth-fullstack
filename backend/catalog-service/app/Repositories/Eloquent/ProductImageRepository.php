<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Product\ProductImageDto;
use App\Dto\Product\ProductImageResponseDto;
use App\Models\Product;
use App\Models\ProductImage;
use App\Repositories\Interfaces\ProductImageRepositoryInterface;

final class ProductImageRepository implements ProductImageRepositoryInterface
{
    public function getByProductId(int $productId): array
    {
        return ProductImage::query()
            ->where('product_id', $productId)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(ProductImageResponseDto::fromModel(...))
            ->all();
    }

    public function getObjectKeysByStore(int $storeId): array
    {
        return ProductImage::query()
            ->whereIn('product_id', Product::withTrashed()->select('id')->where('store_id', $storeId))
            ->pluck('object_key')
            ->all();
    }

    public function findObjectKey(int $productId, int $imageId): ?string
    {
        $key = ProductImage::query()->where('product_id', $productId)->whereKey($imageId)->value('object_key');

        return $key !== null ? (string) $key : null;
    }

    public function nextPosition(int $productId): int
    {
        $last = ProductImage::query()->where('product_id', $productId)->max('position');

        return $last !== null ? (int) $last + 1 : 0;
    }

    public function create(ProductImageDto $data): ProductImageResponseDto
    {
        return ProductImageResponseDto::fromModel(ProductImage::create($data->toArray()));
    }

    public function delete(int $imageId): void
    {
        ProductImage::query()->whereKey($imageId)->delete();
    }
}
