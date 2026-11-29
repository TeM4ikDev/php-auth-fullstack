<?php

declare(strict_types=1);

namespace Tests\Doubles;

use App\Repository\TransactionManagerInterface;

final class ImmediateTransactionManager implements TransactionManagerInterface
{
    public function transaction(callable $operation): mixed
    {
        return $operation();
    }
}
