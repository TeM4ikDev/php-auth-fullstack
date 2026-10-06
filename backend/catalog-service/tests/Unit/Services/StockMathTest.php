<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Stock\StockMath;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StockMathTest extends TestCase
{
    #[Test]
    public function available_is_quantity_minus_reserved(): void
    {
        self::assertSame(7, StockMath::available(10, 3));
    }

    #[Test]
    public function it_finds_no_shortages_when_stock_covers_the_request(): void
    {
        $shortages = StockMath::findShortages([1 => 10, 2 => 5], [1 => 3, 2 => 5]);

        self::assertSame([], $shortages);
    }

    #[Test]
    public function it_finds_a_shortage_when_requested_exceeds_available(): void
    {
        $shortages = StockMath::findShortages([1 => 10, 2 => 2], [1 => 3, 2 => 5]);

        self::assertSame([2 => ['requested' => 5, 'available' => 2]], $shortages);
    }

    #[Test]
    public function missing_stock_row_counts_as_zero_available(): void
    {
        $shortages = StockMath::findShortages([], [1 => 1]);

        self::assertSame([1 => ['requested' => 1, 'available' => 0]], $shortages);
    }
}
