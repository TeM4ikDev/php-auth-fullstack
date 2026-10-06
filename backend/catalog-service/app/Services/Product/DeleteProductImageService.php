<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Models\ProductImage;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

final class DeleteProductImageService
{
    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function execute(int $storeId, int $productId, int $imageId): void
    {
        if ($this->products->getById($storeId, $productId) === null) {
            abort(404, 'Product not found.');
        }

        $image = ProductImage::query()->where('id', $imageId)->where('product_id', $productId)->first();

        if ($image === null) {
            abort(404, 'Product image not found.');
        }

        Storage::disk('media')->delete($image->object_key);
        $image->delete();

        Cache::tags(["store:{$storeId}:products"])->flush();
    }
}
