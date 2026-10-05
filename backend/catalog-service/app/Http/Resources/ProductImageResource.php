<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Dto\ProductImageDto;

final class ProductImageResource
{
    public static function fromDto(ProductImageDto $dto): array
    {
        return [
            'id' => $dto->id,
            'productId' => $dto->productId,
            'url' => $dto->url,
            'position' => $dto->position,
        ];
    }
}
