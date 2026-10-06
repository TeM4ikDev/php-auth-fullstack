<?php

declare(strict_types=1);

namespace App\Http\Resources\Store;

use App\Dto\Store\StoreResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var StoreResponseDto $resource */
        $resource = $this->resource;

        return [
            'id' => $resource->id,
            'name' => $resource->name,
            'slug' => $resource->slug,
            'currency' => $resource->currency,
            'status' => $resource->status,
        ];
    }
}
