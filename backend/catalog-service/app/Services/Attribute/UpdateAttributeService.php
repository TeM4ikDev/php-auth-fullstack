<?php

declare(strict_types=1);

namespace App\Services\Attribute;

use App\Dto\Attribute\AttributeDto;
use App\Dto\Attribute\AttributeResponseDto;
use App\Exceptions\AttributeNotFoundException;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use App\Services\Cache\CatalogCache;

final class UpdateAttributeService
{
    public function __construct(
        private readonly AttributeRepositoryInterface $attributes,
        private readonly CatalogCache $cache,
    ) {}

    public function execute(int $id, AttributeDto $data): AttributeResponseDto
    {
        $attribute = $this->attributes->update($id, $data)
            ?? throw new AttributeNotFoundException;

        $this->cache->products($data->storeId)->flush();

        return $attribute;
    }
}
