<?php

declare(strict_types=1);

namespace App\Dto\Outbox;

use App\Dto\Product\ProductResponseDto;
use App\Dto\Stock\StockResponseDto;
use App\Enums\EventType;

final readonly class OutboxEventDto
{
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

    private static function productPayload(ProductResponseDto $product): array
    {
        return [
            'id' => $product->id,
            'storeId' => $product->storeId,
            'categoryId' => $product->categoryId,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'name' => $product->name,
            'priceMinor' => $product->priceMinor,
            'currency' => $product->currency,
            'status' => $product->status,
            'attributes' => $product->attributes,
        ];
    }
}
