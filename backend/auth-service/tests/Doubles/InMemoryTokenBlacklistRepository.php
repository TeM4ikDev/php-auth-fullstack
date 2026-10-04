<?php

declare(strict_types=1);

namespace Tests\Doubles;

use App\Repository\TokenBlacklistRepositoryInterface;

final class InMemoryTokenBlacklistRepository implements TokenBlacklistRepositoryInterface
{
    private array $revoked = [];

    public function revoke(string $jti, int $ttlSeconds): void
    {
        $this->revoked[$jti] = true;
    }

    public function isRevoked(string $jti): bool
    {
        return isset($this->revoked[$jti]);
    }
}
