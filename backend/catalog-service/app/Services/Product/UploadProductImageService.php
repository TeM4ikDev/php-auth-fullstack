<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductImageDto;
use App\Dto\Product\ProductImageResponseDto;
use App\Dto\Product\UploadProductImageDto;
use App\Exceptions\ProductNotFoundException;
use App\Repositories\Interfaces\ProductImageRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Cache\CatalogCache;
use App\Services\Media\ProductImageStorage;
use Illuminate\Support\Str;

final class UploadProductImageService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductImageRepositoryInterface $images,
        private readonly CatalogCache $cache,
        private readonly ProductImageStorage $storage,
    ) {}

    public function execute(UploadProductImageDto $dto): ProductImageResponseDto
    {
        if ($this->products->getById($dto->storeId, $dto->productId) === null) {
            throw new ProductNotFoundException;
        }

        $objectKey = sprintf('products/%d/%s.%s', $dto->productId, Str::uuid(), $dto->extension);

        $this->storage->put($objectKey, $dto->contents, $dto->mime);

        $image = $this->images->create(new ProductImageDto(
            productId: $dto->productId,
            objectKey: $objectKey,
            originalName: $dto->originalName,
            mime: $dto->mime,
            sizeBytes: strlen($dto->contents),
            position: $this->images->nextPosition($dto->productId),
        ));

        $this->cache->products($dto->storeId)->flush();

        return $image;
    }
}
