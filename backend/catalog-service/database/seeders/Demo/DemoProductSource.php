<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

final class DemoProductSource
{
    private const PATH = __DIR__.'/products.json';

    public function products(): Collection
    {
        return collect(File::json(self::PATH, JSON_THROW_ON_ERROR))->map(DemoProduct::fromArray(...));
    }
}
