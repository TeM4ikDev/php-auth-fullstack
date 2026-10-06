<?php

declare(strict_types=1);

namespace Tests\Doubles;

use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;

final class InMemoryTokenBlacklist implements TokenBlacklistRepositoryInterface
{
    /** @var array<string, true> */
    private array $revoked = [];

    public function revoke(string $jti): void
    {
        $this->revoked[$jti] = true;
    }

    public function isRevoked(string $jti): bool
    {
        return isset($this->revoked[$jti]);
    }
}
