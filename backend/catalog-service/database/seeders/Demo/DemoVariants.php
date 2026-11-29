<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Support\Collection;
use InvalidArgumentException;

final class DemoVariants
{
    public const PER_PRODUCT = 6;

    private const QUANTITY_STEP = 7;

    private const QUANTITY_LIMIT = 100;

    private const SETS = [
        'phone_storage' => ['storage', 'Storage', ['64 GB' => 100, '128 GB' => 110, '256 GB' => 125, '512 GB' => 145, '1 TB' => 170, '2 TB' => 210]],
        'laptop_storage' => ['storage', 'Storage', ['256 GB' => 100, '512 GB' => 112, '1 TB' => 128, '2 TB' => 150, '4 TB' => 185, '8 TB' => 240]],
        'clothing_size' => ['size', 'Size', ['M' => 100, 'S' => 100, 'L' => 100, 'XL' => 105, 'XS' => 100, 'XXL' => 110]],
        'mens_shoe_size' => ['size', 'Size', ['EU 42' => 100, 'EU 41' => 100, 'EU 43' => 100, 'EU 40' => 100, 'EU 44' => 100, 'EU 45' => 100]],
        'womens_shoe_size' => ['size', 'Size', ['EU 38' => 100, 'EU 37' => 100, 'EU 39' => 100, 'EU 36' => 100, 'EU 40' => 100, 'EU 35' => 100]],
        'volume' => ['volume', 'Volume', ['50 ml' => 100, '30 ml' => 70, '75 ml' => 135, '100 ml' => 160, '150 ml' => 210, '200 ml' => 260]],
        'pack' => ['pack', 'Pack', ['1 pc' => 100, '2-pack' => 190, '3-pack' => 270, '4-pack' => 350, '6-pack' => 510, '12-pack' => 960]],
        'edition' => ['edition', 'Edition', ['Standard' => 100, 'Gift box' => 105, 'Care kit' => 108, 'Extended warranty' => 112, 'Premium case' => 115, 'Collector set' => 130]],
        'package' => ['package', 'Package', ['Item only' => 100, 'With delivery' => 105, 'With assembly' => 110, 'With extended warranty' => 112, 'Set of 2' => 190, 'Set of 4' => 370]],
        'trim' => ['trim', 'Trim', ['Base' => 100, 'Comfort' => 106, 'Sport' => 112, 'Touring' => 115, 'Premium' => 120, 'Limited' => 130]],
    ];

    private const CATEGORY_SETS = [
        'smartphones' => 'phone_storage',
        'tablets' => 'phone_storage',
        'laptops' => 'laptop_storage',
        'mens-shirts' => 'clothing_size',
        'womens-dresses' => 'clothing_size',
        'tops' => 'clothing_size',
        'mens-shoes' => 'mens_shoe_size',
        'womens-shoes' => 'womens_shoe_size',
        'fragrances' => 'volume',
        'skin-care' => 'volume',
        'beauty' => 'pack',
        'groceries' => 'pack',
        'kitchen-accessories' => 'pack',
        'home-decoration' => 'pack',
        'sports-accessories' => 'pack',
        'mobile-accessories' => 'pack',
        'mens-watches' => 'edition',
        'womens-watches' => 'edition',
        'womens-bags' => 'edition',
        'womens-jewellery' => 'edition',
        'sunglasses' => 'edition',
        'furniture' => 'package',
        'vehicle' => 'trim',
        'motorcycle' => 'trim',
    ];

    public function setFor(string $category): DemoVariantSet
    {
        $key = self::CATEGORY_SETS[$category]
            ?? throw new InvalidArgumentException("No variant set for category {$category}.");

        return new DemoVariantSet(...self::SETS[$key]);
    }

    public function sets(): Collection
    {
        return collect(self::SETS)
            ->map(static fn (array $set): DemoVariantSet => new DemoVariantSet(...$set))
            ->unique('code')
            ->values();
    }

    public function apply(DemoProduct $product, int $index): DemoProduct
    {
        $set = $this->setFor($product->category);
        $label = array_keys($set->pricePercents)[$index];
        $isBase = $index === 0;

        return new DemoProduct(
            sku: $isBase ? $product->sku : sprintf('%s-%d', $product->sku, $index + 1),
            name: $isBase ? $product->name : "{$product->name}, {$label}",
            category: $product->category,
            description: $product->description,
            priceMinor: intdiv($product->priceMinor * $set->pricePercents[$label], 100),
            quantity: ($product->quantity + $index * self::QUANTITY_STEP) % self::QUANTITY_LIMIT,
            attributes: [...$product->attributes, $set->code => $label],
            images: $product->images,
        );
    }
}
