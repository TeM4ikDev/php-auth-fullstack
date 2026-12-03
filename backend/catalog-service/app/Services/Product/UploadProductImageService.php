<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\ProductImageDto;
use App\Dto\Product\ProductImageResponseDto;
use App\Dto\Product\UploadProductImageDto;
use App\Exceptions\ProductNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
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
        private readonly TransactionManagerInterface $transactionManager,
        private readonly ProductChangePublisher $changes,
    ) {}

    public function execute(UploadProductImageDto $dto): ProductImageResponseDto
    {
        if ($this->products->getById($dto->storeId, $dto->productId) === null) {
            throw new ProductNotFoundException;
        }

        $objectKey = sprintf('products/%d/%s.%s', $dto->productId, Str::uuid(), $dto->extension);

        $this->storage->put($objectKey, $dto->contents, $dto->mime);

        $image = $this->transactionManager->transaction(function () use ($dto, $objectKey): ProductImageResponseDto {
            $image = $this->images->create(new ProductImageDto(
                productId: $dto->productId,
                objectKey: $objectKey,
                originalName: $dto->originalName,
                mime: $dto->mime,
                sizeBytes: strlen($dto->contents),
                position: $this->images->nextPosition($dto->productId),
            ));
            $this->changes->publishUpdate($dto->storeId, $dto->productId);

            return $image;
        });

        $this->cache->products($dto->storeId)->flush();

        return $image;
    }
}
