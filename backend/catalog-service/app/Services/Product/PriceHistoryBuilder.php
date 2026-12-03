<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Product\PriceHistoryResponseDto;
use App\Dto\Product\PricePointResponseDto;
use App\Dto\Product\ProductResponseDto;
use App\Repositories\Interfaces\PriceHistoryRepositoryInterface;
use DateTimeImmutable;

final class PriceHistoryBuilder
{
    public function __construct(private readonly PriceHistoryRepositoryInterface $history) {}

    public function build(ProductResponseDto $product, int $days): PriceHistoryResponseDto
    {
        $to = new DateTimeImmutable;
        $from = $to->modify("-{$days} days");
        $points = $this->history->getSince($product->id, $from);
        $before = $this->history->getLatestBefore($product->id, $from);

        if ($before !== null) {
            array_unshift($points, new PricePointResponseDto($before->priceMinor, $from, $before->id));
        }

        if ($points === []) {
            $points = [new PricePointResponseDto($product->priceMinor, $from)];
        }

        return new PriceHistoryResponseDto($product->currency, $from, $to, $points);
    }
}
