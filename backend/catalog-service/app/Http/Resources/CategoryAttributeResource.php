<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Dto\CategoryAttributeDto;

final class CategoryAttributeResource
{
    public static function fromDto(CategoryAttributeDto $dto): array
    {
        return [
            'attributeId' => $dto->attributeId,
            'code' => $dto->code,
            'name' => $dto->name,
            'type' => $dto->type,
            'options' => $dto->options,
            'isRequired' => $dto->isRequired,
            'position' => $dto->position,
        ];
    }
}
