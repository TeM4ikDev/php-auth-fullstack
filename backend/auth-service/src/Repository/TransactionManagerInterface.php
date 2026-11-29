<?php

declare(strict_types=1);

namespace App\Repository;

interface TransactionManagerInterface
{
    public function transaction(callable $operation): mixed;
}
