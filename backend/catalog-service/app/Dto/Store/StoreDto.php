<?php

declare(strict_types=1);

namespace App\Dto\Store;

final readonly class StoreDto
{
    public function __construct(
        public ?string $name = null,
        public ?string $slug = null,
        public ?string $currency = null,
        public ?string $status = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter(
            ['name' => $this->name, 'slug' => $this->slug, 'currency' => $this->currency, 'status' => $this->status],
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
