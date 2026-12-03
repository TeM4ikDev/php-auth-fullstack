<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Order\NewOrderHistoryEntryDto;
use App\Models\OrderHistory;
use App\Repositories\Interfaces\OrderHistoryRepositoryInterface;
use DateTimeImmutable;

final class OrderHistoryRepository implements OrderHistoryRepositoryInterface
{
    private const MOMENT_FORMAT = 'Y-m-d H:i:s.uP';

    public function add(NewOrderHistoryEntryDto $entry): void
    {
        OrderHistory::query()->insert([
            'order_id' => $entry->orderId,
            'stage' => $entry->stage->value,
            'note' => $entry->note,
            'occurred_at' => (new DateTimeImmutable)->format(self::MOMENT_FORMAT),
        ]);
    }
}
