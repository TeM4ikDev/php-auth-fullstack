<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Infrastructure\Interfaces\TransactionManagerInterface;
use Illuminate\Support\Facades\DB;

final readonly class EloquentTransactionManager implements TransactionManagerInterface
{
    public function beginTransaction(): void
    {
        DB::beginTransaction();
    }

    public function commit(): void
    {
        DB::commit();
    }

    public function rollBack(): void
    {
        DB::rollBack();
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback(...));
    }

    public function afterCommit(callable $callback): void
    {
        DB::afterCommit($callback(...));
    }
}
