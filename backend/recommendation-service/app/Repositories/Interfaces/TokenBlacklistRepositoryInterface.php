<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface TokenBlacklistRepositoryInterface
{
    public function isRevoked(string $jti): bool;
}
