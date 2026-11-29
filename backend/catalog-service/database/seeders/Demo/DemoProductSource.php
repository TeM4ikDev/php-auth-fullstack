<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

final class DemoProductSource
{
    private const PATH = __DIR__.'/products.json';

    public function __construct(private readonly DemoVariants $variants) {}

    public function products(): Collection
    {
        $base = $this->mixCategories(
            collect(File::json(self::PATH, JSON_THROW_ON_ERROR))->map(DemoProduct::fromArray(...)),
        );

        return collect(range(0, DemoVariants::PER_PRODUCT - 1))->flatMap(
            fn (int $index) => $base->map(fn (DemoProduct $product) => $this->variants->apply($product, $index)),
        );
    }

    // The storefront lists products in creation order, so neighbouring rows must come from different categories.
    private function mixCategories(Collection $products): Collection
    {
        $groups = $products->groupBy('category');

        return collect(range(0, $groups->max->count() - 1))->flatMap(
            static fn (int $row) => $groups->map(static fn (Collection $group) => $group->get($row))->filter()->values(),
        );
    }
}
