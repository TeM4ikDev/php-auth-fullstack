<?php

declare(strict_types=1);

namespace App\Dto\Outbox;

use App\Dto\Category\CategoryResponseDto;
use App\Dto\Product\FilterableAttributeDto;
use App\Dto\Product\ProductResponseDto;
use App\Dto\Stock\StockResponseDto;
use App\Dto\Store\StoreResponseDto;
use App\Enums\EventType;

final readonly class OutboxEventDto
{
    private const DELETED_STORE_STATUS = 'deleted';

    public function __construct(
        public EventType $type,
        public array $payload,
    ) {}

    public static function productCreated(ProductResponseDto $product): self
    {
        return new self(EventType::ProductCreated, self::productPayload($product));
    }

    public static function productUpdated(ProductResponseDto $product): self
    {
        return new self(EventType::ProductUpdated, self::productPayload($product));
    }

    public static function stockChanged(StockResponseDto $stock): self
    {
        return new self(EventType::StockChanged, [
            'productId' => $stock->productId,
            'storeId' => $stock->storeId,
            'quantity' => $stock->quantity,
            'reserved' => $stock->reserved,
            'available' => $stock->available(),
        ]);
    }

    public static function categoryCreated(CategoryResponseDto $category): self
    {
        return new self(EventType::CategoryCreated, self::categoryPayload($category));
    }

    public static function categoryUpdated(CategoryResponseDto $category): self
    {
        return new self(EventType::CategoryUpdated, self::categoryPayload($category));
    }

    public static function categoryDeleted(int $storeId, int $categoryId): self
    {
        return new self(EventType::CategoryDeleted, ['id' => $categoryId, 'storeId' => $storeId]);
    }

    public static function storeUpdated(StoreResponseDto $store): self
    {
        return new self(EventType::StoreUpdated, ['id' => $store->id, 'name' => $store->name, 'status' => $store->status]);
    }

    public static function storeDeleted(int $storeId): self
    {
        return new self(EventType::StoreUpdated, ['id' => $storeId, 'status' => self::DELETED_STORE_STATUS]);
    }

    private static function categoryPayload(CategoryResponseDto $category): array
    {
        return [
            'id' => $category->id,
            'storeId' => $category->storeId,
            'parentId' => $category->parentId,
            'name' => $category->name,
        ];
    }

    private static function productPayload(ProductResponseDto $product): array
    {
        return [
            'id' => $product->id,
            'storeId' => $product->storeId,
            'categoryId' => $product->categoryId,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'name' => $product->name,
            'description' => $product->description,
            'priceMinor' => $product->priceMinor,
            'currency' => $product->currency,
            'status' => $product->status,
            'attributes' => $product->attributes,
            'filterableAttributes' => array_map(
                static fn (FilterableAttributeDto $attribute): array => $attribute->toArray(),
                $product->filterableAttributes,
            ),
            'images' => $product->images,
        ];
    }
}
