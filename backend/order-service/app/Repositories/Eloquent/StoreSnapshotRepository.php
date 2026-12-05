<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Store\StoreSnapshotDto;
use App\Enums\StoreStatus;
use App\Models\StoreSnapshot;
use App\Repositories\Interfaces\StoreSnapshotRepositoryInterface;

final class StoreSnapshotRepository implements StoreSnapshotRepositoryInterface
{
    private const MOMENT_FORMAT = 'Y-m-d H:i:s.uP';

    public function saveIfNewer(StoreSnapshotDto $store): void
    {
        $moment = $store->occurredAt->format(self::MOMENT_FORMAT);

        StoreSnapshot::query()->insertOrIgnore([
            'store_id' => $store->storeId,
            'status' => $store->status,
            'source_occurred_at' => $moment,
        ]);

        StoreSnapshot::query()
            ->whereKey($store->storeId)
            ->where('source_occurred_at', '<', $moment)
            ->update(['status' => $store->status, 'source_occurred_at' => $moment]);
    }

    public function isClosed(int $storeId): bool
    {
        return StoreSnapshot::query()->whereKey($storeId)->where('status', '!=', StoreStatus::Active->value)->exists();
    }
}
