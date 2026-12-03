<?php

declare(strict_types=1);

namespace App\Http\Resources\Product;

use App\Dto\Product\PriceHistoryResponseDto;
use App\Dto\Product\PricePointResponseDto;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PriceHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $history = $this->resource;
        assert($history instanceof PriceHistoryResponseDto);

        return [
            'currency' => $history->currency,
            'from' => $history->from->format(DateTimeInterface::ATOM),
            'to' => $history->to->format(DateTimeInterface::ATOM),
            'points' => array_map(
                static fn (PricePointResponseDto $point): array => [
                    'id' => $point->id,
                    'priceMinor' => $point->priceMinor,
                    'recordedAt' => $point->recordedAt->format(DateTimeInterface::ATOM),
                ],
                $history->points,
            ),
        ];
    }
}
