<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\ProductImageDto;
use App\Domain\Entity;
use App\Domain\Exception\ProductNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Domain\Storage\MediaStorageInterface;
use Illuminate\Support\Str;

final class UploadProductImage
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly MediaStorageInterface $storage,
    ) {
    }

    public function handle(
        int $storeId,
        int $productId,
        string $originalName,
        string $extension,
        string $mime,
        string $contents,
    ): ProductImageDto {
        if ($this->repository->findOneBy(Entity::Product, [['id', '=', $productId], ['store_id', '=', $storeId]]) === null) {
            throw new ProductNotFoundException();
        }

        $objectKey = sprintf('products/%d/%s.%s', $productId, Str::uuid(), $extension);

        $this->storage->put($objectKey, $contents, $mime);

        $position = $this->repository->countBy(Entity::ProductImage, [['product_id', '=', $productId]]);

        $id = $this->repository->insert(Entity::ProductImage, [
            'product_id' => $productId,
            'object_key' => $objectKey,
            'original_name' => $originalName,
            'mime' => $mime,
            'size_bytes' => strlen($contents),
            'position' => $position,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return ProductImageDto::fromRow($this->repository->find(Entity::ProductImage, $id));
    }
}
