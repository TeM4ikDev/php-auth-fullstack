<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Dto\Stock\StockResponseDto;
use App\Dto\Stock\StockShortageDto;
use App\Services\Stock\StockShortageFinder;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StockShortageFinderTest extends TestCase
{
    #[Test]
    public function available_stock_is_quantity_minus_reserved(): void
    {
        self::assertSame(7, (new StockResponseDto(1, 1, 10, 3))->available());
    }

    #[Test]
    public function it_finds_no_shortage_when_everything_is_available(): void
    {
        self::assertSame([], (new StockShortageFinder)->find([1 => 10, 2 => 5], [1 => 3, 2 => 5]));
    }

    #[Test]
    public function it_reports_only_the_products_that_are_short(): void
    {
        self::assertEquals(
            [new StockShortageDto(2, 5, 2)],
            (new StockShortageFinder)->find([1 => 10, 2 => 2], [1 => 3, 2 => 5]),
        );
    }

    #[Test]
    public function a_product_without_stock_counts_as_zero_available(): void
    {
        self::assertEquals([new StockShortageDto(1, 1, 0)], (new StockShortageFinder)->find([], [1 => 1]));
    }
}
