<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

/** Только чтение — catalog-service не выдаёт и не отзывает токены, это забота auth-service. */
interface TokenBlacklistRepositoryInterface
{
    public function isRevoked(string $jti): bool;
}
