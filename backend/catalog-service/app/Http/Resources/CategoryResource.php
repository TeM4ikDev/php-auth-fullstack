<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Dto\CategoryDto;

final class CategoryResource
{
    public static function fromDto(CategoryDto $dto): array
    {
        return [
            'id' => $dto->id,
            'storeId' => $dto->storeId,
            'parentId' => $dto->parentId,
            'name' => $dto->name,
            'slug' => $dto->slug,
            'position' => $dto->position,
            'children' => array_map(self::fromDto(...), $dto->children),
        ];
    }
}
