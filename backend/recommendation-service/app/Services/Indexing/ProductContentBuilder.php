<?php

declare(strict_types=1);

namespace App\Services\Indexing;

use App\Dto\Product\ProductAttributeDto;
use App\Dto\Product\ProductDocumentDto;

final class ProductContentBuilder
{
    private const MAX_LENGTH = 1200;

    public function build(ProductDocumentDto $product, array $categoryPath): string
    {
        $parts = [$product->name];

        if ($categoryPath !== []) {
            $parts[] = 'Category: '.implode(', ', $categoryPath);
        }

        if ($product->attributes !== []) {
            $parts[] = implode(', ', array_map(
                static fn (ProductAttributeDto $attribute): string => "{$attribute->name}: {$attribute->value}",
                $product->attributes,
            ));
        }

        $parts[] = $product->description;

        return mb_substr(implode('. ', array_filter($parts, static fn (string $part): bool => $part !== '')), 0, self::MAX_LENGTH);
    }
}
