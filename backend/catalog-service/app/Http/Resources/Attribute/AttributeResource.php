<?php

declare(strict_types=1);

namespace App\Http\Resources\Attribute;

use App\Dto\Attribute\AttributeResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AttributeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var AttributeResponseDto $resource */
        $resource = $this->resource;

        return [
            'id' => $resource->id,
            'storeId' => $resource->storeId,
            'code' => $resource->code,
            'name' => $resource->name,
            'type' => $resource->type,
            'options' => $resource->options,
        ];
    }
}
