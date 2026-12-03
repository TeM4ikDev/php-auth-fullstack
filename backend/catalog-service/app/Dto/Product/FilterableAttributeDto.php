<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class FilterableAttributeDto
{
    public function __construct(
        public string $code,
        public string $name,
        public string $value,
    ) {}

    public function toArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'value' => $this->value];
    }
}
