<?php

declare(strict_types=1);

namespace App\Http\Resources\Category;

use App\Dto\Category\CategoryResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var CategoryResponseDto $resource */
        $resource = $this->resource;

        return [
            'id' => $resource->id,
            'storeId' => $resource->storeId,
            'parentId' => $resource->parentId,
            'name' => $resource->name,
            'slug' => $resource->slug,
            'position' => $resource->position,
            'children' => array_map(
                fn (CategoryResponseDto $child): array => (new self($child))->toArray($request),
                $resource->children,
            ),
        ];
    }
}
