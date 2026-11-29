<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Store\StoreDto;
use App\Dto\Store\StoreResponseDto;
use App\Enums\StoreStatus;
use App\Models\Product;
use App\Models\Store;
use App\Repositories\Interfaces\StoreRepositoryInterface;

final class StoreRepository implements StoreRepositoryInterface
{
    public function getList(?array $ids = null, ?string $status = null): array
    {
        if ($ids === []) {
            return [];
        }

        $query = Store::query()->orderBy('name');

        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->get()->map(StoreResponseDto::fromModel(...))->all();
    }

    public function getById(int $id): ?StoreResponseDto
    {
        $store = Store::query()->find($id);

        return $store !== null ? StoreResponseDto::fromModel($store) : null;
    }

    public function existsSlug(string $slug): bool
    {
        return Store::query()->where('slug', $slug)->exists();
    }

    public function isActive(int $id): bool
    {
        return Store::query()->whereKey($id)->where('status', StoreStatus::Active->value)->exists();
    }

    public function hasProducts(int $id): bool
    {
        return Product::query()->where('store_id', $id)->exists();
    }

    public function create(StoreDto $data): StoreResponseDto
    {
        $store = Store::create([
            'name' => $data->name,
            'slug' => $data->slug,
            'currency' => $data->currency,
            'status' => StoreStatus::Active->value,
        ]);

        return StoreResponseDto::fromModel($store);
    }

    public function update(int $id, StoreDto $data): ?StoreResponseDto
    {
        $store = Store::query()->find($id);

        if ($store === null) {
            return null;
        }

        $store->update($data->toArray());

        return StoreResponseDto::fromModel($store->refresh());
    }

    public function delete(int $id): bool
    {
        $store = Store::query()->find($id);

        return $store !== null && (bool) $store->delete();
    }
}
