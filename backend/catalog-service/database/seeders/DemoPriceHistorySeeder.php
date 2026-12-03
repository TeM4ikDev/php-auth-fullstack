<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductPriceHistory;
use Illuminate\Database\Seeder;

final class DemoPriceHistorySeeder extends Seeder
{
    private const CHUNK_SIZE = 200;

    private const HISTORY_DAYS = 360;

    private const MIN_CHANGES = 4;

    private const MAX_CHANGES = 9;

    private const MIN_FACTOR_PERCENT = 82;

    private const MAX_FACTOR_PERCENT = 125;

    private const SECONDS_PER_DAY = 86400;

    public function run(): void
    {
        Product::query()
            ->has('priceHistory', '<=', 1)
            ->chunkById(self::CHUNK_SIZE, function ($products): void {
                $ids = $products->pluck('id')->all();

                ProductPriceHistory::query()->whereIn('product_id', $ids)->delete();
                ProductPriceHistory::query()->insert($this->rowsFor($products->all()));
            });
    }

    private function rowsFor(array $products): array
    {
        $rows = [];

        foreach ($products as $product) {
            mt_srand($product->id);
            $changes = mt_rand(self::MIN_CHANGES, self::MAX_CHANGES);
            $moments = $this->moments($changes);
            $price = $product->price_minor;

            for ($index = $changes; $index >= 0; $index--) {
                $rows[] = [
                    'product_id' => $product->id,
                    'price_minor' => $price,
                    'recorded_at' => date('Y-m-d H:i:s', $moments[$index]),
                ];
                $price = $this->previousPrice($price);
            }
        }

        return $rows;
    }

    private function moments(int $changes): array
    {
        $now = time();
        $oldest = $now - self::HISTORY_DAYS * self::SECONDS_PER_DAY;
        $moments = [$oldest];

        for ($index = 0; $index < $changes; $index++) {
            $moments[] = mt_rand($oldest + self::SECONDS_PER_DAY, $now - self::SECONDS_PER_DAY);
        }

        sort($moments);

        return $moments;
    }

    private function previousPrice(int $price): int
    {
        $previous = (int) (round($price * mt_rand(self::MIN_FACTOR_PERCENT, self::MAX_FACTOR_PERCENT) / 100 / 10) * 10);

        return max(100, $previous === $price ? $price + 100 : $previous);
    }
}
