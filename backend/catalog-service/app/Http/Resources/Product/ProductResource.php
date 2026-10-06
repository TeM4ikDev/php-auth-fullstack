<?php

declare(strict_types=1);

namespace App\Http\Resources\Product;

use App\Dto\Product\ProductResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var ProductResponseDto $resource */
        $resource = $this->resource;

        return [
            'id' => $resource->id,
            'storeId' => $resource->storeId,
            'categoryId' => $resource->categoryId,
            'sku' => $resource->sku,
            'slug' => $resource->slug,
            'name' => $resource->name,
            'description' => $resource->description,
            'priceMinor' => $resource->priceMinor,
            'currency' => $resource->currency,
            'status' => $resource->status,
            'attributes' => $resource->attributes,
            'images' => $resource->images,
        ];
    }
}
