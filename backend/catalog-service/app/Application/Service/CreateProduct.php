<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\ProductDto;
use App\Domain\Entity;
use App\Domain\Exception\CategoryNotFoundException;
use App\Domain\Exception\DuplicateKeyException;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Messaging\OutboxWriter;

final class CreateProduct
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
        int $categoryId,
        string $sku,
        string $slug,
        string $name,
        ?string $description,
        int $priceMinor,
        string $currency,
        array $attributeValues = [],
    ): ProductDto {
        if ($this->repository->findOneBy(Entity::Category, [['id', '=', $categoryId], ['store_id', '=', $storeId]]) === null) {
            throw new CategoryNotFoundException();
        }

        $this->assertSkuAndSlugFree($storeId, $sku, $slug);

        return $this->repository->transaction(function () use (
            $storeId, $categoryId, $sku, $slug, $name, $description, $priceMinor, $currency, $attributeValues,
        ): ProductDto {
            $now = date('Y-m-d H:i:s');

            $productId = $this->repository->insert(Entity::Product, [
                'store_id' => $storeId,
                'category_id' => $categoryId,
                'sku' => $sku,
                'slug' => $slug,
                'name' => $name,
                'description' => $description,
                'price_minor' => $priceMinor,
                'currency' => $currency,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->syncAttributeValues->handle($categoryId, $productId, $attributeValues);

            $this->repository->insert(Entity::Stock, [
                'product_id' => $productId,
                'store_id' => $storeId,
                'quantity' => 0,
                'reserved' => 0,
                'updated_at' => $now,
            ]);

            $row = $this->repository->find(Entity::Product, $productId);
            $dto = $this->hydrate->handle($row);

            $this->outbox->append('product.created', [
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

    private function assertSkuAndSlugFree(int $storeId, string $sku, string $slug): void
    {
        if ($this->repository->findOneBy(Entity::Product, [
            ['store_id', '=', $storeId], ['sku', '=', $sku], ['deleted_at', 'IS', null],
        ]) !== null) {
            throw new DuplicateKeyException(sprintf('SKU "%s" is already taken in this store.', $sku));
        }

        if ($this->repository->findOneBy(Entity::Product, [
            ['store_id', '=', $storeId], ['slug', '=', $slug], ['deleted_at', 'IS', null],
        ]) !== null) {
            throw new DuplicateKeyException(sprintf('Product slug "%s" is already taken in this store.', $slug));
        }
    }
}
