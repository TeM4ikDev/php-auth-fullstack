<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

final class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $suffix = Str::lower(Str::random(8));

        return [
            'sku' => Str::upper("SKU-{$suffix}"),
            'slug' => "product-{$suffix}",
            'name' => "Product {$suffix}",
            'description' => null,
            'price_minor' => 1000,
            'currency' => 'USD',
            'status' => ProductStatus::Active->value,
        ];
    }
}
