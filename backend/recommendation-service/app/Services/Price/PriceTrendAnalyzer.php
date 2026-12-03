<?php

declare(strict_types=1);

namespace App\Services\Price;

use App\Dto\Price\PricePointDto;
use App\Dto\Price\PricePointResponseDto;
use App\Dto\Price\PriceTrendResponseDto;
use DateTimeImmutable;
use DateTimeInterface;

final class PriceTrendAnalyzer
{
    private const PERCENT = 100;

    private const PERCENT_PRECISION = 1;

    public function analyze(array $points, int $days): ?PriceTrendResponseDto
    {
        if ($points === []) {
            return null;
        }

        usort($points, static fn (PricePointDto $a, PricePointDto $b): int => $a->recordedAt <=> $b->recordedAt);
        $prices = array_map(static fn (PricePointDto $point): int => $point->priceMinor, $points);
        $start = $prices[0];
        $current = $prices[count($prices) - 1];
        $changes = 0;
        $lastChangedAt = null;

        foreach ($points as $index => $point) {
            if ($index > 0 && $point->priceMinor !== $points[$index - 1]->priceMinor) {
                $changes++;
                $lastChangedAt = $point->recordedAt->format('Y-m-d');
            }
        }

        return new PriceTrendResponseDto(
            $days,
            $start,
            $current,
            min($prices),
            max($prices),
            $start === 0 ? null : round(($current - $start) / $start * self::PERCENT, self::PERCENT_PRECISION),
            $changes,
            $lastChangedAt,
            (new DateTimeImmutable)->format(DateTimeInterface::ATOM),
            array_map(
                static fn (PricePointDto $point): PricePointResponseDto => new PricePointResponseDto(
                    $point->priceMinor,
                    $point->recordedAt->format(DateTimeInterface::ATOM),
                ),
                $points,
            ),
        );
    }
}
