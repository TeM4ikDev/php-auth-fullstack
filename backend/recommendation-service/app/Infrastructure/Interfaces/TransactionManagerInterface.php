<?php

declare(strict_types=1);

namespace App\Infrastructure\Interfaces;

interface TransactionManagerInterface
{
    public function transaction(callable $callback): mixed;
}
