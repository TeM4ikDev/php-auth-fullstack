<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;

final class ProductResponseDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $storeId,
        public readonly int $categoryId,
        public readonly string $sku,
        public readonly string $slug,
        public readonly string $name,
        public readonly ?string $description,
        public readonly int $priceMinor,
        public readonly string $currency,
        public readonly string $status,
        public readonly array $attributes = [],
        public readonly array $images = [],
    ) {
    }

    public static function fromModel(Product $product): self
    {
        return new self(
            $product->id,
            $product->store_id,
            $product->category_id,
            $product->sku,
            $product->slug,
            $product->name,
            $product->description,
            $product->price_minor,
            $product->currency,
            $product->status,
            self::resolveAttributes($product),
            $product->images->map(static fn (ProductImage $image): string => '/media/' . $image->object_key)->all(),
        );
    }

    private static function resolveAttributes(Product $product): array
    {
        $result = [];

        foreach ($product->attributeValues as $value) {
            assert($value instanceof ProductAttributeValue);

            $code = $value->attribute->code;

            $result[$code] = match (true) {
                $value->option_id !== null => $value->option?->value,
                $value->value_string !== null => $value->value_string,
                $value->value_number !== null => (float) $value->value_number,
                $value->value_bool !== null => (bool) $value->value_bool,
                default => null,
            };
        }

        return $result;
    }
}
