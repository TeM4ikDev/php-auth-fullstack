<?php

declare(strict_types=1);

namespace App\Dto\Store;

use App\Models\Store;

final class StoreResponseDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly string $currency,
        public readonly string $status,
    ) {
    }

    public static function fromModel(Store $store): self
    {
        return new self($store->id, $store->name, $store->slug, $store->currency, $store->status);
    }
}
