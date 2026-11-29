<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StoreStatus;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

final class StoreFactory extends Factory
{
    protected $model = Store::class;

    public function definition(): array
    {
        $suffix = Str::lower(Str::random(8));

        return [
            'name' => "Store {$suffix}",
            'slug' => "store-{$suffix}",
            'currency' => 'USD',
            'status' => StoreStatus::Active->value,
        ];
    }
}
