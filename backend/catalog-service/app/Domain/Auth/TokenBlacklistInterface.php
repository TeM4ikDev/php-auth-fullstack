<?php

declare(strict_types=1);

namespace App\Domain\Auth;

/** Только чтение — catalog-service не выдаёт и не отзывает токены, это забота auth-service. */
interface TokenBlacklistInterface
{
    public function isRevoked(string $jti): bool;
}
