<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Order\NewOrderHistoryEntryDto;

interface OrderHistoryRepositoryInterface
{
    public function add(NewOrderHistoryEntryDto $entry): void;
}
