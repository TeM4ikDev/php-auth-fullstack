<?php

declare(strict_types=1);

namespace App\Repository;

interface TokenBlacklistRepositoryInterface
{
    public function isRevoked(string $jti): bool;
}
