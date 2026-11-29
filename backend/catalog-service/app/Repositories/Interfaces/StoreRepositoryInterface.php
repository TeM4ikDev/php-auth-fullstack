<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Store\StoreDto;
use App\Dto\Store\StoreResponseDto;

interface StoreRepositoryInterface
{
    public function getList(?array $ids = null, ?string $status = null): array;

    public function getById(int $id): ?StoreResponseDto;

    public function existsSlug(string $slug): bool;

    public function isActive(int $id): bool;

    public function hasProducts(int $id): bool;

    public function create(StoreDto $data): StoreResponseDto;

    public function update(int $id, StoreDto $data): ?StoreResponseDto;

    public function delete(int $id): bool;
}
