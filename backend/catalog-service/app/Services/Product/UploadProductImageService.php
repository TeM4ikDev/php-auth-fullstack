<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductImageDto;
use App\Dto\Product\ProductImageResponseDto;
use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductImageRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class UploadProductImageService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductImageRepositoryInterface $images,
    ) {}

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

        $image = $this->images->create(new ProductImageDto(
            productId: $productId,
            objectKey: $objectKey,
            originalName: $originalName,
            mime: $mime,
            sizeBytes: strlen($contents),
            position: $this->images->nextPosition($productId),
        ));

        Cache::tags(["store:{$storeId}:products"])->flush();

        return $image;
    }
}
