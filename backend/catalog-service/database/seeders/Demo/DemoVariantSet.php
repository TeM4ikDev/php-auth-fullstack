<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

final readonly class DemoVariantSet
{
    public function __construct(
        public string $code,
        public string $name,
        public array $pricePercents,
    ) {}
}
