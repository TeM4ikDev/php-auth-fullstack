<?php

declare(strict_types=1);

namespace App\Services\Attribute;

use App\Exceptions\AttributeNotFoundException;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class DeleteAttributeService
{
    public function __construct(
        private readonly AttributeRepositoryInterface $attributes,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(int $storeId, int $id): void
    {
        if (! $this->attributes->delete($storeId, $id)) {
            throw new AttributeNotFoundException;
        }

        $this->cache->products($storeId)->flush();
    }
}
