<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Dto\StockDto;

final class StockResource
{
    public static function fromDto(StockDto $dto): array
    {
        return [
            'productId' => $dto->productId,
            'storeId' => $dto->storeId,
            'quantity' => $dto->quantity,
            'reserved' => $dto->reserved,
            'available' => $dto->available(),
        ];
    }
}
