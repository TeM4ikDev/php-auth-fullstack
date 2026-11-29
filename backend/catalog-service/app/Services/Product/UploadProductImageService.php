<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductImageResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Models\ProductImage;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class UploadProductImageService
{
    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function execute(
        int $storeId,
        int $productId,
        string $originalName,
        string $extension,
        string $mime,
        string $contents,
    ): ProductImageResponseDto {
        if ($this->products->getById($storeId, $productId) === null) {
            throw new ProductNotFoundException;
        }

        $objectKey = sprintf('products/%d/%s.%s', $productId, Str::uuid(), $extension);

        Storage::disk('media')->put($objectKey, $contents, ['visibility' => 'public', 'mimetype' => $mime]);

        $position = ProductImage::query()->where('product_id', $productId)->count();

        $image = ProductImage::create([
            'product_id' => $productId,
            'object_key' => $objectKey,
            'original_name' => $originalName,
            'mime' => $mime,
            'size_bytes' => strlen($contents),
            'position' => $position,
        ]);

        Cache::tags(["store:{$storeId}:products"])->flush();

        return ProductImageResponseDto::fromModel($image);
    }
}
