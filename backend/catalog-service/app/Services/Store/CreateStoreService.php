<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Dto\Store\StoreDto;
use App\Dto\Store\StoreResponseDto;
use App\Exceptions\StoreSlugTakenException;
use App\Repositories\Interfaces\StoreRepositoryInterface;

final class CreateStoreService
{
    public function __construct(private readonly StoreRepositoryInterface $stores) {}

    public function execute(StoreDto $data): StoreResponseDto
    {
        $slug = (string) $data->slug;

        if ($this->stores->existsSlug($slug)) {
            throw new StoreSlugTakenException($slug);
        }

        return $this->stores->create($data);
    }
}
