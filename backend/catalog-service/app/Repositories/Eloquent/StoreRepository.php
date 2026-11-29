<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Store\StoreDto;
use App\Dto\Store\StoreResponseDto;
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

    public function create(StoreDto $data): StoreResponseDto
    {
        if (Store::query()->where('slug', $data->slug)->exists()) {
            abort(409, sprintf('Store slug "%s" is already taken.', $data->slug));
        }

        $store = Store::create([
            'name' => $data->name,
            'slug' => $data->slug,
            'currency' => $data->currency,
            'status' => 'active',
        ]);

        return StoreResponseDto::fromModel($store);
    }

    public function update(int $id, StoreDto $data): StoreResponseDto
    {
        $store = Store::query()->find($id);

        if ($store === null) {
            abort(404, 'Store not found.');
        }

        $store->update($data->toArray());

        return StoreResponseDto::fromModel($store->refresh());
    }

    public function delete(int $id): bool
    {
        $store = Store::query()->find($id);

        if ($store === null) {
            abort(404, 'Store not found.');
        }

        return (bool) $store->delete();
    }
}
