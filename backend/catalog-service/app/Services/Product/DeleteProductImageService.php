<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Exceptions\ProductImageNotFoundException;
use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductImageRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

final class DeleteProductImageService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductImageRepositoryInterface $images,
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

        Storage::disk('media')->delete($objectKey);
        $this->images->delete($imageId);

        Cache::tags(["store:{$storeId}:products"])->flush();
    }
}
