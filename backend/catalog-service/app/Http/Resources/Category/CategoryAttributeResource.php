<?php

declare(strict_types=1);

namespace App\Http\Resources\Category;

use App\Dto\Category\CategoryAttributeResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CategoryAttributeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var CategoryAttributeResponseDto $resource */
        $resource = $this->resource;

        return [
            'attributeId' => $resource->attributeId,
            'code' => $resource->code,
            'name' => $resource->name,
            'type' => $resource->type,
            'options' => $resource->options,
            'isRequired' => $resource->isRequired,
            'position' => $resource->position,
        ];
    }
}
