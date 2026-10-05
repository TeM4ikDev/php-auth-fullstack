<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Dto\AttributeDto;

final class AttributeResource
{
    public static function fromDto(AttributeDto $dto): array
    {
        return [
            'id' => $dto->id,
            'storeId' => $dto->storeId,
            'code' => $dto->code,
            'name' => $dto->name,
            'type' => $dto->type,
            'options' => $dto->options,
        ];
    }
}
