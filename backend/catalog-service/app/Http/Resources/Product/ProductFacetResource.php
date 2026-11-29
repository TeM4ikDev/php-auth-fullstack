<?php

declare(strict_types=1);

namespace App\Http\Resources\Product;

use App\Dto\Product\ProductFacetDto;
use App\Dto\Product\ProductFacetValueDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductFacetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $facet = $this->resource;
        assert($facet instanceof ProductFacetDto);

        return [
            'code' => $facet->code,
            'name' => $facet->name,
            'values' => array_map(
                static fn (ProductFacetValueDto $value): array => ['value' => $value->value, 'count' => $value->count],
                $facet->values,
            ),
        ];
    }
}
