<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Dto\StoreDto;

final class StoreResource
{
    public static function fromDto(StoreDto $dto): array
    {
        return [
            'id' => $dto->id,
            'name' => $dto->name,
            'slug' => $dto->slug,
            'currency' => $dto->currency,
            'status' => $dto->status,
        ];
    }
}
