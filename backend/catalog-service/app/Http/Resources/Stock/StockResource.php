<?php

declare(strict_types=1);

namespace App\Http\Resources\Stock;

use App\Dto\Stock\StockResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var StockResponseDto $resource */
        $resource = $this->resource;

        return [
            'productId' => $resource->productId,
            'storeId' => $resource->storeId,
            'quantity' => $resource->quantity,
            'reserved' => $resource->reserved,
            'available' => $resource->available(),
        ];
    }
}
