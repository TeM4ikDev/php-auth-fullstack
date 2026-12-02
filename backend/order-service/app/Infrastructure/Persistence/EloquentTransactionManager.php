<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Infrastructure\Interfaces\TransactionManagerInterface;
use Illuminate\Support\Facades\DB;

final readonly class EloquentTransactionManager implements TransactionManagerInterface
{
    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback(...));
    }
}
