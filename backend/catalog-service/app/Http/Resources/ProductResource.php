<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Dto\ProductDto;

final class ProductResource
{
    public static function fromDto(ProductDto $dto): array
    {
        return [
            'id' => $dto->id,
            'storeId' => $dto->storeId,
            'categoryId' => $dto->categoryId,
            'sku' => $dto->sku,
            'slug' => $dto->slug,
            'name' => $dto->name,
            'description' => $dto->description,
            'priceMinor' => $dto->priceMinor,
            'currency' => $dto->currency,
            'status' => $dto->status,
            'attributes' => $dto->attributes,
            'images' => $dto->images,
        ];
    }
}
