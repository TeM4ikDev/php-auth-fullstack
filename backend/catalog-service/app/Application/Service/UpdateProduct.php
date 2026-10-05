<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\ProductDto;
use App\Domain\Entity;
use App\Domain\Exception\ProductNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Messaging\OutboxWriter;

final class UpdateProduct
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly SyncProductAttributeValues $syncAttributeValues,
        private readonly HydrateProductDto $hydrate,
        private readonly OutboxWriter $outbox,
    ) {
    }

    /** @param array<string, mixed> $attributeValues code => значение */
    public function handle(
        int $storeId,
        int $productId,
        string $name,
        ?string $description,
        int $priceMinor,
        string $status,
        array $attributeValues = [],
    ): ProductDto {
        $product = $this->repository->findOneBy(Entity::Product, [
            ['id', '=', $productId], ['store_id', '=', $storeId], ['deleted_at', 'IS', null],
        ]);

        if ($product === null) {
            throw new ProductNotFoundException();
        }

        return $this->repository->transaction(function () use ($product, $productId, $name, $description, $priceMinor, $status, $attributeValues): ProductDto {
            $this->repository->update(Entity::Product, $productId, [
                'name' => $name,
                'description' => $description,
                'price_minor' => $priceMinor,
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->syncAttributeValues->handle((int) $product['category_id'], $productId, $attributeValues);

            $row = $this->repository->find(Entity::Product, $productId);
            $dto = $this->hydrate->handle($row);

            $this->outbox->append('product.updated', [
                'id' => $dto->id,
                'storeId' => $dto->storeId,
                'categoryId' => $dto->categoryId,
                'sku' => $dto->sku,
                'slug' => $dto->slug,
                'name' => $dto->name,
                'priceMinor' => $dto->priceMinor,
                'currency' => $dto->currency,
                'status' => $dto->status,
                'attributes' => $dto->attributes,
            ]);

            return $dto;
        });
    }
}
