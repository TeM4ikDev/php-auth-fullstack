<?php

declare(strict_types=1);

namespace App\Http\Resources\Product;

use App\Dto\Product\ProductImageResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resource = $this->resource;

        return [
            'id' => $resource->id,
            'productId' => $resource->productId,
            'url' => $resource->url,
            'position' => $resource->position,
        ];
    }
}
