<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Store\StoreAccessDto;
use App\Enums\StoreRole;
use App\Models\StoreUser;
use App\Repositories\Interfaces\StoreUserRepositoryInterface;

final class StoreUserRepository implements StoreUserRepositoryInterface
{
    public function getAccess(int $userId): ?StoreAccessDto
    {
        $storeIds = StoreUser::query()->where('user_id', $userId)->pluck('store_id');

        if ($storeIds->isEmpty()) {
            return null;
        }

        return new StoreAccessDto(
            $storeIds->containsStrict(null),
            $storeIds->filter(static fn (mixed $id): bool => $id !== null)->map(static fn (mixed $id): int => (int) $id)->values()->all(),
        );
    }

    public function isSuperadmin(int $userId): bool
    {
        return StoreUser::query()->where('user_id', $userId)->whereNull('store_id')->exists();
    }

    public function addSuperadmin(int $userId): void
    {
        StoreUser::create(['user_id' => $userId, 'store_id' => null, 'role' => StoreRole::Superadmin->value]);
    }

    public function addStoreAdmin(int $userId, int $storeId): void
    {
        StoreUser::create(['user_id' => $userId, 'store_id' => $storeId, 'role' => StoreRole::StoreAdmin->value]);
    }
}
