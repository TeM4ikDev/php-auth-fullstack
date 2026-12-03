<?php

declare(strict_types=1);

namespace App\Services\Price;

use App\Dto\Price\PriceHistoryQueryDto;
use App\Dto\Product\ScoredProductResponseDto;

final class PriceTrendService
{
    public function __construct(
        private readonly PriceHistoryClientInterface $history,
        private readonly PriceTrendAnalyzer $analyzer,
    ) {}

    public function attach(int $storeId, array $candidates, int $days): array
    {
        return array_map(function (ScoredProductResponseDto $candidate) use ($storeId, $days): ScoredProductResponseDto {
            $points = $this->history->points(new PriceHistoryQueryDto($storeId, $candidate->card->id, $days));

            return $candidate->withCard($candidate->card->withPriceTrend($this->analyzer->analyze($points, $days)));
        }, $candidates);
    }
}
