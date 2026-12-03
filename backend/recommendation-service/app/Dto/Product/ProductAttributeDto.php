<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ProductAttributeDto
{
    public function __construct(
        public string $name,
        public string $value,
    ) {}

    public function toArray(): array
    {
        return ['name' => $this->name, 'value' => $this->value];
    }
}
