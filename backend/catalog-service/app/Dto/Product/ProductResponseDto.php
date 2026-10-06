<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;

final class ProductResponseDto
{
    /**
     * @param array<string, mixed> $attributes code => значение
     * @param list<string> $images публичные URL (/media/{objectKey})
     */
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

    /** Ожидает $product с загруженными attributeValues.attribute, attributeValues.option, images. */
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

    /** @return array<string, mixed> */
    private static function resolveAttributes(Product $product): array
    {
        $result = [];

        foreach ($product->attributeValues as $value) {
            /** @var ProductAttributeValue $value */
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
